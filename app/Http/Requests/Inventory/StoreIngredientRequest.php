<?php

namespace App\Http\Requests\Inventory;

use App\Enums\CounterOwnershipType;
use App\Enums\MeasurementUnit;
use App\Models\Counter;
use App\Models\Ingredient;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            return $user->can('create', [Ingredient::class, CounterOwnershipType::VendorOperated, $routeVendor]);
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter) {
            return $user->can('create', [
                Ingredient::class,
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
                ? $user->can('create', [Ingredient::class, CounterOwnershipType::VendorOperated, $vendor])
                : $user->isSuperAdmin();
        }

        return $user->can('create', [Ingredient::class, CounterOwnershipType::UniversityOwned, null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id', 'required_if:ownership_type,vendor_operated'],
            'sku' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'base_unit' => ['required', Rule::enum(MeasurementUnit::class)],
            'standard_unit_cost' => ['required', 'numeric', 'min:0'],
            'default_reorder_level' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            [$ownership, $vendorId] = $this->resolvedOwnershipTarget();
            $normalizedSku = Str::upper(trim($this->string('sku')->value()));

            if ($normalizedSku === '') {
                return;
            }

            if ($ownership === CounterOwnershipType::VendorOperated && $vendorId === null) {
                return;
            }

            $duplicate = Ingredient::query()
                ->where('ownership_type', $ownership->value)
                ->when(
                    $ownership === CounterOwnershipType::VendorOperated,
                    fn (Builder $q) => $q->where('vendor_id', $vendorId),
                    fn (Builder $q) => $q->whereNull('vendor_id'),
                )
                ->where('sku', $normalizedSku)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('sku', 'This ingredient SKU already exists for the selected owner.');
            }
        });
    }

    /**
     * @return array{0: CounterOwnershipType, 1: ?int}
     */
    private function resolvedOwnershipTarget(): array
    {
        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            return [CounterOwnershipType::VendorOperated, $routeVendor->id];
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter) {
            return [
                $routeCounter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                $routeCounter->isVendorOperated() ? $routeCounter->vendor_id : null,
            ];
        }

        $ownership = CounterOwnershipType::tryFrom($this->string('ownership_type')->value())
            ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $ownership === CounterOwnershipType::VendorOperated && $this->filled('vendor_id')
            ? $this->integer('vendor_id')
            : null;

        return [$ownership, $vendorId];
    }
}
