<?php

namespace App\Http\Requests\Finance;

use App\Enums\CounterOwnershipType;
use App\Models\ExpenseCategory;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            return $user->can('create', [ExpenseCategory::class, CounterOwnershipType::VendorOperated, $routeVendor]);
        }

        $ownership = CounterOwnershipType::tryFrom($this->string('ownership_type')->value())
            ?? CounterOwnershipType::UniversityOwned;

        if ($ownership === CounterOwnershipType::VendorOperated) {
            if (! $this->filled('vendor_id')) {
                return $user->isSuperAdmin();
            }

            $vendor = Vendor::find($this->integer('vendor_id'));

            return $vendor instanceof Vendor
                ? $user->can('create', [ExpenseCategory::class, CounterOwnershipType::VendorOperated, $vendor])
                : $user->isSuperAdmin();
        }

        return $user->can('create', [ExpenseCategory::class, CounterOwnershipType::UniversityOwned, null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id', 'required_if:ownership_type,vendor_operated'],
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'is_direct_cogs_overhead' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $routeVendor = $this->route('vendor');
            $ownership = $routeVendor instanceof Vendor
                ? CounterOwnershipType::VendorOperated
                : (CounterOwnershipType::tryFrom($this->string('ownership_type')->value()) ?? CounterOwnershipType::UniversityOwned);
            $vendorId = $routeVendor instanceof Vendor
                ? $routeVendor->id
                : ($ownership === CounterOwnershipType::VendorOperated && $this->filled('vendor_id')
                    ? $this->integer('vendor_id')
                    : null);

            $code = Str::upper(trim($this->string('code')->value()));
            if ($code === '' || ($ownership === CounterOwnershipType::VendorOperated && $vendorId === null)) {
                return;
            }

            $duplicate = ExpenseCategory::query()
                ->where('ownership_type', $ownership->value)
                ->when(
                    $ownership === CounterOwnershipType::VendorOperated,
                    fn (Builder $q) => $q->where('vendor_id', $vendorId),
                    fn (Builder $q) => $q->whereNull('vendor_id'),
                )
                ->where('code', $code)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('code', 'This expense category code already exists for the selected owner.');
            }
        });
    }
}
