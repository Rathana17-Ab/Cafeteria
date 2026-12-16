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

class UpdateIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ingredient = $this->route('ingredient');

        if ($user === null || ! $ingredient instanceof Ingredient) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor
            && (! $ingredient->isVendorOwned() || $ingredient->vendor_id !== $routeVendor->id)) {
            return false;
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter && ! $ingredient->matchesCounterOwnership($routeCounter)) {
            return false;
        }

        return $user->can('update', $ingredient);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
            $ingredient = $this->route('ingredient');
            if (! $ingredient instanceof Ingredient) {
                return;
            }

            $normalizedSku = Str::upper(trim($this->string('sku')->value()));
            if ($normalizedSku === '') {
                return;
            }

            $ownership = $ingredient->ownership_type ?? CounterOwnershipType::UniversityOwned;
            $duplicate = Ingredient::query()
                ->where('ownership_type', $ownership->value)
                ->when(
                    $ownership === CounterOwnershipType::VendorOperated && $ingredient->vendor_id !== null,
                    fn (Builder $q) => $q->where('vendor_id', $ingredient->vendor_id),
                    fn (Builder $q) => $q->whereNull('vendor_id'),
                )
                ->where('sku', $normalizedSku)
                ->whereKeyNot($ingredient->id)
                ->exists();

            if ($duplicate) {
                $validator->errors()->add('sku', 'This ingredient SKU already exists for the selected owner.');
            }
        });
    }
}
