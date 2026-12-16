<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\BusinessAgreement;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class AgreementController extends Controller
{
    public function index(Vendor $vendor): View
    {
        Gate::authorize('viewFinancials', $vendor);

        $agreements = $vendor->agreements()
            ->with(['counter:id,name,slug', 'approver:id,name'])
            ->latest('effective_from')
            ->latest('id')
            ->paginate(15);

        return view('vendor.agreements.index', compact('vendor', 'agreements'));
    }

    public function show(Vendor $vendor, BusinessAgreement $agreement): View
    {
        if ($agreement->vendor_id !== $vendor->id) {
            abort(404);
        }

        Gate::authorize('viewFinancials', $vendor);
        Gate::authorize('view', $agreement);

        $agreement->load([
            'counter:id,name,slug',
            'approver:id,name',
            'terminator:id,name',
            'supersededBy:id,agreement_code,title',
            'logs.actor:id,name',
        ]);

        $ordersCount = $agreement->orders()->count();

        return view('vendor.agreements.show', compact('vendor', 'agreement', 'ordersCount'));
    }
}
