<?php

namespace App\Http\Controllers;

use App\Support\ListFilters;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Customer;
// use Illuminate\Support\Facades\Log;
// use App\Models\CustomerAddress; // Pastikan Model ini ada
// use App\Models\CustomerContact; // Pastikan Model ini ada
// use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CustomerProfileController extends Controller
{
    public function index(Request $request)
    {
        $search = ListFilters::term($request);

        $query = Customer::query()
            // Eager load the relations the profile modal needs.
            ->with(['contacts', 'addresses', 'bookings.products'])
            ->latest();
        ListFilters::search($query, $search, ['company_name', 'email', 'contacts.name']);
        ListFilters::dates($query, $request);
        match ($request->query('status')) {
            'active' => $query->where('status', 'active'),
            'inactive' => $query->where('status', '!=', 'active'),
            default => null,
        };
        match ($request->query('profile')) {
            'complete' => $query->where('profile_completed', true),
            'incomplete' => $query->where('profile_completed', false),
            default => null,
        };
        $customers = $query->paginate(10)->withQueryString();

        // Jika ini request AJAX untuk pencarian
        if ($request->ajax()) {
            return view('admin.customerList.table', compact('customers'))->render();
        }

        return view('admin.customerList.index', compact('customers', 'search'));
    }
    public function showCompleteProfile()
    {
        $user = Auth::guard('customer')->user();
        if ($user?->customer?->profile_completed) {
            return redirect()->route('customer.dashboard');
        }
        return view('customer.profile.complete');
    }


    public function store(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email|unique:customers,email',
            'industry' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:255',
            'name'         => 'required|string|max:255',
            'address_line' => 'required|string',
            'contact_phone' => 'nullable|string', // Pastikan divalidasi juga
        ]);

        try {
            DB::beginTransaction();

            // 1. Buat User
            $user = User::create([
                'username' => strtolower(str_replace(' ', '', $request->name)) . rand(10, 99),
                'email'    => $request->email,
                'password' => Hash::make(\Illuminate\Support\Str::random(48)),
                'role'     => 'customer',
            ]);

            // 2. Buat Customer (Pastikan user_id dan name sudah fillable di Model)
            $customer = Customer::create([
                'user_id'           => $user->id,
                'name'              => $request->name,
                'company_name'      => $request->company_name,
                'industry'          => $request->industry ?? '-',
                'npwp' => $request->npwp,
                'email'             => $request->email,
                'status'            => 'active',
                'profile_completed' => true
            ]);

            // 3. Simpan Alamat
            $customer->addresses()->create([
                'type'         => 'office',
                'address_line' => $request->address_line,
                'city'         => $request->city ?? '-',
                'country'      => 'Indonesia',
            ]);

            // 4. Simpan Contact
            $customer->contacts()->create([
                'name'       => $request->name,
                'phone'      => $request->contact_phone ?? '-',
                'email'      => $request->email,
                'is_primary' => true
            ]);

            DB::commit();
            return redirect()->route('admin.customerList.index')->with('success', __('Customer account created. Use Forgot Password on the customer login page to set the account password.'));
        } catch (\Exception $e) {
            DB::rollBack();
            // Gunakan \Log untuk melihat detail error di storage/logs/laravel.log jika masih gagal
            \Log::error($e->getMessage());
            return back()->withErrors(['error' => __('Unable to create the customer. Please try again.')])->withInput();
        }
    }

    /**
     * Fungsi untuk Customer melengkapi profile sendiri
     */
    public function completeProfile(Request $request)
    {
        $user = Auth::guard('customer')->user();
        abort_unless($user, 403);

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'industry' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id, 'unique:customers,email,' . ($user->customer?->id ?? 'NULL')],
            'address_line' => 'required|string|max:1000',
            'city' => 'required|string|max:255',
            'postal_code' => 'nullable|string|max:20',
            'pic_name' => 'required|string|max:255',
            'pic_email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
            'position' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:100',
        ]);

        DB::transaction(function () use ($user, $validated) {
            // Registration already creates the customer row. Update it instead of
            // creating a duplicate profile for the same user.
            $customer = Customer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_name' => $validated['company_name'],
                    'email' => $validated['email'],
                    'industry' => $validated['industry'],
                    'npwp' => $validated['npwp'] ?? null,
                    'phone' => $validated['phone'],
                    'profile_completed' => true,
                    'status' => 'active',
                ]
            );

            $customer->addresses()->updateOrCreate(
                ['type' => 'office'],
                [
                    'address_line' => $validated['address_line'],
                    'city' => $validated['city'],
                    'postal_code' => $validated['postal_code'] ?? null,
                    'country' => 'Indonesia',
                ]
            );

            $customer->contacts()->updateOrCreate(
                ['is_primary' => true],
                [
                    'name' => $validated['pic_name'],
                    'email' => $validated['pic_email'],
                    'phone' => $validated['phone'],
                    'position' => $validated['position'] ?? null,
                    'is_primary' => true,
                ]
            );
        });

        return redirect()->route('customer.dashboard')->with('success', __('Profile completed.'));
    }

    /**
     * Menampilkan form edit profil
     */

    public function edit()
    {
        $user = Auth::guard('customer')->user();
        $user->load(['customer.addresses', 'customer.contacts']);

        return view('customer.profile.profile_edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::guard('customer')->user();
        $customer = $user->customer;

        if (!$customer) {
            return back()->withErrors(['error' => __('Customer profile not found.')]);
        }

        // ✅ VALIDASI (SUDAH FIX)
        $request->validate([
            'username'         => 'required|string|max:255',
            'email'            => ['required', 'email', 'unique:users,email,' . $user->id, 'unique:customers,email,' . $customer->id],
            'company_name'     => 'required|string|max:255',
            'address_line'     => 'required|string',
            'contact_name'     => 'required|string|max:255', // ✅ ini penting
            'contact_phone'    => 'required|string|max:20',
            'contact_position' => 'nullable|string|max:255',
            'contact_whatsapp' => 'nullable|string|max:20',
            'industry'         => 'nullable|string',
            'city'             => 'nullable|string',
            'npwp'             => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // ✅ 1. UPDATE USER
            $user->update([
                'username' => $request->username,
                'email'    => $request->email,
            ]);

            // ✅ 2. UPDATE CUSTOMER
            $customer->update([
                'company_name' => $request->company_name,
                'industry'     => $request->industry,
                'npwp'         => $request->npwp,
                'email'        => $request->email,
                'phone'        => $request->contact_phone,
            ]);

            // ✅ 3. UPDATE ADDRESS
            $customer->addresses()->updateOrCreate(
                ['type' => 'office'],
                [
                    'address_line' => $request->address_line,
                    'city'         => $request->city,
                    'country'      => 'Indonesia',
                ]
            );

            // ✅ 4. UPDATE CONTACT (INI YANG PALING PENTING)
            $customer->contacts()->updateOrCreate(
                ['is_primary' => true],
                [
                    'name'     => $request->contact_name, // ✅ mapping benar
                    'position' => $request->contact_position,
                    'phone'    => $request->contact_phone,
                    'whatsapp' => $request->contact_whatsapp,
                    'email'    => $request->email,
                ]
            );

            DB::commit();

            return redirect()->route('customer.profile')
                ->with('success', __('Profile updated.'));
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Update Profile Error: ' . $e->getMessage());

            return back()->withErrors([
                'error' => __('Unable to save your profile. Please try again.')
            ])->withInput();
        }
    }


    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        Auth::guard('customer')->user()->update(['password' => Hash::make($validated['password'])]);
        return back()->with('success', __('Password updated.'));
    }

    public function updateAdmin(Request $request, $id)
    {
        $customer = Customer::with(['contacts', 'addresses', 'user'])->findOrFail($id);

        $request->validate([
            'company_name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($customer->user_id), \Illuminate\Validation\Rule::unique('customers', 'email')->ignore($customer->id)],
            'contact_name' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:30',
            'address_line' => 'required|string|max:1000',
            'industry' => 'nullable|string|max:255',
            'npwp' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            // Update user
            $customer = Customer::whereKey($id)->lockForUpdate()->firstOrFail();
            if (!$customer->user) {
                throw new \RuntimeException('The customer account is missing. Restore the linked account before editing.');
            }
            $accountChanges = ['email'=>$request->email];
            if (\App\Services\SuperadminAccess::isSuperadmin() && $request->filled('password')) {
                $password = $request->validate(['password'=>['required','confirmed',Password::defaults()]])['password'];
                if (!\App\Services\SuperadminAccess::confirmedAccountChange()) throw \Illuminate\Validation\ValidationException::withMessages(['password'=>__('Confirm the account change before resetting a customer password.')]);
                $accountChanges['password']=Hash::make($password);
                $accountChanges['remember_token']=\Illuminate\Support\Str::random(60);
            }
            $customer->user->forceFill($accountChanges)->save();

            // Update customer
            $customer->update([
                'company_name' => $request->company_name,
                'industry'     => $request->industry,
                'npwp' => $request->npwp,
                'email'        => $request->email,
            ]);

            // Update address
            $customer->addresses()->updateOrCreate(
                ['type' => 'office'],
                [
                    'address_line' => $request->address_line,
                    'country' => 'Indonesia'
                ]
            );

            // Update contact
            $customer->contacts()->updateOrCreate(
                ['is_primary' => true],
                [
                    'name'  => $request->contact_name,
                    'phone' => $request->contact_phone,
                    'email' => $request->email
                ]
            );

            DB::commit();

            return back()->with('success', __('Customer updated!'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Customer update failed', ['customer_id' => $id, 'exception' => $e]);
            return back()->withErrors(['customer' => __('Unable to update the customer. Check the linked account and try again.')])->withInput();
        }
    }

    public function destroy($id)
    {
        if (\App\Services\SuperadminAccess::overriding()) {
            $customer = Customer::findOrFail($id);
            $user = $customer->user;
            app(\App\Services\AdminRecordHistory::class)->delete($customer);
            if ($user && $user->fresh()) app(\App\Services\AdminRecordHistory::class)->delete($user);
            return back()->with('success',__('Customer removed with a traceable audit snapshot.'));
        }

        try {
            DB::beginTransaction();

            $customer = Customer::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($customer->bookings()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['customer' => __('This customer has order history and cannot be deleted.')]);
            }

            // Hapus User terkait jika ada (opsional, tergantung logic Anda)
            if ($customer->user_id) {
                $customer->user?->delete();
            }

            // Alamat dan Contact biasanya terhapus otomatis jika menggunakan onCascadeDelete di migration
            // Jika tidak, hapus manual:

            $customer->delete();

            DB::commit();
            return back()->with('success', __('Customer moved to Trash.'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => __('This customer cannot be deleted because related records exist.')]);
        }
    }
}
