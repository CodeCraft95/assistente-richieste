<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCustomerRequestStatus;
use App\Models\CustomerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('stato');
        if (! is_string($status) || ! isset(CustomerRequest::STATUSES[$status])) {
            $status = null;
        }

        $query = CustomerRequest::query()->select(['id', 'name', 'email', 'work_type', 'status', 'created_at']);
        if ($status !== null) {
            $query->where('status', $status);
        }

        $requests = $query->latest()->orderByDesc('id')->paginate(15)->appends(['stato' => $status]);

        return view('panel.requests.index', [
            'requests' => $requests,
            'status' => $status,
        ]);
    }

    public function show(CustomerRequest $customerRequest): View
    {
        $customerRequest->load('responseDraft.approver');

        return view('panel.requests.show', ['customerRequest' => $customerRequest]);
    }

    public function update(UpdateCustomerRequestStatus $request, CustomerRequest $customerRequest): RedirectResponse
    {
        $customerRequest->status = $request->validated('status');
        $customerRequest->save();

        return to_route('panel.show', $customerRequest)->with('status_updated', true);
    }

    public function destroy(CustomerRequest $customerRequest): RedirectResponse
    {
        DB::transaction(function () use ($customerRequest): void {
            $customerRequest->responseDraft()->delete();
            $customerRequest->delete();
        });

        return to_route('panel.index')->with('request_deleted', true);
    }
}
