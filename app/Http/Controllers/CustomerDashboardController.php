<?php

namespace App\Http\Controllers;

use App\Support\ListFilters;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerDashboardController extends Controller
{

    public function index(Request $request)
    {
        $user = Auth::guard('customer')->user();

        // 2. Ambil profil customernya
        $customer = $user->customer;

        if (!$customer) {
            return redirect()->route('customer.login')->withErrors(['error' => __('Customer profile not found.')]);
        }

        $query = $customer->bookings()->with(['products', 'dispatchRecord']);

        // ... sisa kode pencarian (search) tetap sama ...
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('booking_code', 'like', '%' . $searchTerm . '%')
                    ->orWhereHas('products', function ($pq) use ($searchTerm) {
                        $pq->where('product_name', 'like', '%' . $searchTerm . '%');
                    });
            });
        }

        ListFilters::exact($query->getQuery(), $request->query('status'), ['pending', 'approved', 'processing', 'completed']);
        ListFilters::dates($query->getQuery(), $request);
        $data = $query->latest()->paginate(10);

        if ($request->ajax()) {
            return view('customer.dashboard.table', compact('data'))->render();
        }

        return view('customer.dashboard.index', compact('data'));
    }
}
