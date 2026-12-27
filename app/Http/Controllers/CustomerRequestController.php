<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\CustomerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function create(): View
    {
        return view('requests.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        if (! $request->hasFilledHoneypot()) {
            CustomerRequest::create([
                ...$request->safe()->only(['name', 'email', 'work_type', 'message']),
                'privacy_accepted_at' => now(),
            ]);
        }

        return to_route('requests.create')->with('request_sent', true);
    }
}
