<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\SupplierStatus;
use App\Models\Counter;
use App\Models\Supplier;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $supplier = $this->route('supplier');

        if ($user === null || ! $supplier instanceof Supplier) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor
            && (! $supplier->isVendorOwned() || $supplier->vendor_id !== $routeVendor->id)) {
            return false;
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter && ! $supplier->matchesCounterOwnership($routeCounter)) {
            return false;
        }

        return $user->can('update', $supplier);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:140'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'status' => ['required', Rule::enum(SupplierStatus::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $supplier = $this->route('supplier');
            if (! $supplier instanceof Supplier) {
                return;
            }

            $code = Str::upper(trim($this->string('supplier_code')->value()));
            if ($code !== '' && Supplier::query()->where('supplier_code', $code)->whereKeyNot($supplier->id)->exists()) {
                $validator->errors()->add('supplier_code', 'This supplier code is already in use.');
            }
        });
    }
}
