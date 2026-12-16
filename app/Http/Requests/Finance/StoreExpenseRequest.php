<?php

namespace App\Http\Requests\Finance;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Models\Counter;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter) {
            return $user->can('create', [Expense::class, $routeCounter]);
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            $method = ExpenseAllocationMethod::tryFrom($this->string('allocation_method')->value())
                ?? ExpenseAllocationMethod::Direct;
            if ($method === ExpenseAllocationMethod::Direct && $this->filled('counter_id')) {
                $counter = Counter::find($this->integer('counter_id'));
                if ($counter instanceof Counter) {
                    return $counter->isVendorOperated()
                        && $counter->vendor_id === $routeVendor->id
                        && $user->can('create', [Expense::class, $counter]);
                }
            }

            return $user->can('createAllocated', [Expense::class, CounterOwnershipType::VendorOperated, $routeVendor]);
        }

        $method = ExpenseAllocationMethod::tryFrom($this->string('allocation_method')->value())
            ?? ExpenseAllocationMethod::Direct;

        if ($method === ExpenseAllocationMethod::Direct && $this->filled('counter_id')) {
            $counter = Counter::find($this->integer('counter_id'));
            if ($counter instanceof Counter) {
                return $user->can('create', [Expense::class, $counter]);
            }
        }

        $ownership = CounterOwnershipType::tryFrom($this->string('ownership_type')->value())
            ?? CounterOwnershipType::UniversityOwned;
        $vendor = $ownership === CounterOwnershipType::VendorOperated && $this->filled('vendor_id')
            ? Vendor::find($this->integer('vendor_id'))
            : null;

        return $user->can('createAllocated', [Expense::class, $ownership, $vendor]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeCounter = $this->route('counter');
        $allocationRule = $routeCounter instanceof Counter
            ? ['nullable', Rule::in([ExpenseAllocationMethod::Direct->value])]
            : ['nullable', Rule::enum(ExpenseAllocationMethod::class)];

        return [
            'ownership_type' => ['nullable', Rule::enum(CounterOwnershipType::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'allocation_method' => $allocationRule,
            'counter_id' => ['nullable', 'integer', 'exists:counters,id'],
            'counter_ids' => ['nullable', 'array'],
            'counter_ids.*' => ['required_with:counter_ids', 'integer', 'exists:counters,id', 'distinct'],
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'integer', 'min:1'],
            'incurred_on' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'khqr', 'other'])],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'auto_approve' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            [$ownership, $vendorId, $method] = $this->resolveTargetOwnership();

            if ($method === ExpenseAllocationMethod::Direct) {
                if (! $this->route('counter') instanceof Counter && ! $this->filled('counter_id')) {
                    $validator->errors()->add('counter_id', 'Select a counter for a direct counter expense.');
                } elseif ($this->filled('counter_id')) {
                    $counter = Counter::find($this->integer('counter_id'));
                    if ($counter instanceof Counter && ! $this->counterMatchesOwner($counter, $ownership, $vendorId)) {
                        $validator->errors()->add('counter_id', 'Selected counter does not match the expense owner.');
                    }
                }
            } else {
                $ids = $this->input('counter_ids');
                if (! is_array($ids) || count(array_unique($ids)) < 2) {
                    $validator->errors()->add('counter_ids', 'Select at least two counters for shared overhead allocation.');
                } else {
                    $counters = Counter::query()->whereIn('id', array_unique(array_map('intval', $ids)))->get();
                    foreach ($counters as $counter) {
                        if (! $this->counterMatchesOwner($counter, $ownership, $vendorId)) {
                            $validator->errors()->add('counter_ids', 'Allocated counters cannot cross university and vendor ownership boundaries.');
                            break;
                        }
                    }
                }
            }

            if ($this->filled('expense_category_id')) {
                $category = ExpenseCategory::find($this->integer('expense_category_id'));
                if ($category instanceof ExpenseCategory && ! $category->matchesOwner($ownership, $vendorId)) {
                    $validator->errors()->add('expense_category_id', 'Expense category does not belong to this owner.');
                }
            }

            if ($this->filled('supplier_id')) {
                $supplier = Supplier::find($this->integer('supplier_id'));
                if ($supplier instanceof Supplier
                    && (($supplier->ownership_type ?? CounterOwnershipType::UniversityOwned) !== $ownership || $supplier->vendor_id !== $vendorId)) {
                    $validator->errors()->add('supplier_id', 'Selected supplier does not belong to this owner.');
                }
            }
        });
    }

    /**
     * @return array{0: CounterOwnershipType, 1: ?int, 2: ExpenseAllocationMethod}
     */
    private function resolveTargetOwnership(): array
    {
        $method = ExpenseAllocationMethod::tryFrom($this->string('allocation_method')->value())
            ?? ExpenseAllocationMethod::Direct;

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter) {
            return [
                $routeCounter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                $routeCounter->isVendorOperated() ? $routeCounter->vendor_id : null,
                ExpenseAllocationMethod::Direct,
            ];
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor) {
            return [CounterOwnershipType::VendorOperated, $routeVendor->id, $method];
        }

        if ($method === ExpenseAllocationMethod::Direct && $this->filled('counter_id')) {
            $counter = Counter::find($this->integer('counter_id'));
            if ($counter instanceof Counter) {
                return [
                    $counter->ownership_type ?? CounterOwnershipType::UniversityOwned,
                    $counter->isVendorOperated() ? $counter->vendor_id : null,
                    $method,
                ];
            }
        }

        $ownership = CounterOwnershipType::tryFrom($this->string('ownership_type')->value())
            ?? CounterOwnershipType::UniversityOwned;
        $vendorId = $ownership === CounterOwnershipType::VendorOperated && $this->filled('vendor_id')
            ? $this->integer('vendor_id')
            : null;

        return [$ownership, $vendorId, $method];
    }

    private function counterMatchesOwner(Counter $counter, CounterOwnershipType $ownership, ?int $vendorId): bool
    {
        $cOwnership = $counter->ownership_type ?? CounterOwnershipType::UniversityOwned;
        $cVendorId = $counter->isVendorOperated() ? $counter->vendor_id : null;

        return $cOwnership === $ownership && $cVendorId === $vendorId;
    }
}
