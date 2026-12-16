<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\CounterOwnershipType;
use App\Enums\SupplierStatus;
use App\Models\Counter;
use App\Models\Supplier;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            return $user->can('create', [Supplier::class, CounterOwnershipType::VendorOperated, $routeVendor]);
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter) {
            return $user->can('create', [
                Supplier::class,
                $routeCounter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                $routeCounter->vendor,
            ]);
        }

        $ownership = CounterOwnershipType::tryFrom($this->string('ownership_type')->value())
            ?? CounterOwnershipType::UniversityOwned;

        if ($ownership === CounterOwnershipType::VendorOperated) {
            if (! $this->filled('vendor_id')) {
                return $user->isSuperAdmin();
            }

            $vendor = Vendor::find($this->integer('vendor_id'));

            return $vendor instanceof Vendor
                ? $user->can('create', [Supplier::class, CounterOwnershipType::VendorOperated, $vendor])
                : $user->isSuperAdmin();
        }

        return $user->can('create', [Supplier::class, CounterOwnershipType::UniversityOwned, null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id', 'required_if:ownership_type,vendor_operated'],
            'supplier_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:140'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'status' => ['nullable', Rule::enum(SupplierStatus::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $code = Str::upper(trim($this->string('supplier_code')->value()));
            if ($code === '') {
                return;
            }

            if (Supplier::query()->where('supplier_code', $code)->exists()) {
                $validator->errors()->add('supplier_code', 'This supplier code is already in use.');
            }
        });
    }
}
