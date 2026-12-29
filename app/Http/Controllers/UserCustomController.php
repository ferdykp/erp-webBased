<?php

namespace App\Http\Controllers;

use App\Support\ListFilters;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserCustomController extends Controller
{
    /**
     * Customer profile page.
     */
    public function index()
    {
        $user = Auth::guard('customer')->user();

        return view('customer.profile.myprofile', compact('user'));
    }

    //     ]);

    /**
     * Update data profil (Nama, Email, Telepon).
     */
    public function update(Request $request)
    {
        $user = Auth::guard('customer')->user();

        $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);
        return redirect()->route('customer.profile')->with('success', __('Profile Change'));
    }

    public function edit()
    {
        $user = Auth::guard('customer')->user();
        return view('customer.profile.profile_edit', compact('user'));
    }

    /**
     * Update password customer.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password:customer'],
            'password'         => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = Auth::guard('customer')->user();

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', __('Password changed.'));
    }

    public function history(Request $request)
    {
        $user = auth('customer')->user();

        if (!$user) {
            return redirect()->route('customer.login');
        }

        if (!$user->customer) {
            return redirect()->route('customer.profile.complete');
        }

        $query = \App\Models\Booking::where('customer_id', $user->customer->id)->with(['products', 'dispatchRecord'])->latest();
        ListFilters::search($query, ListFilters::term($request), ['booking_code', 'products.product_name']);
        ListFilters::exact($query, $request->query('status'), ['pending', 'approved', 'processing', 'completed']);
        ListFilters::dates($query, $request);
        $history = $query->paginate(10)->withQueryString();

        return view('customer.booking.history', compact('history', 'user'));
    }
}
