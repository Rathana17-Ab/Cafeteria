<?php

namespace App\Http\Requests\Finance;

use App\Models\Counter;
use App\Models\Expense;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;

class VoidExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $expense = $this->route('expense');

        if ($user === null || ! $expense instanceof Expense) {
            return false;
        }

        $routeCounter = $this->route('counter');
        if ($routeCounter instanceof Counter && $expense->counter_id !== $routeCounter->id) {
            return false;
        }

        $routeVendor = $this->route('vendor');
        if ($routeVendor instanceof Vendor && (! $expense->isVendorOwned() || $expense->vendor_id !== $routeVendor->id)) {
            return false;
        }

        return $user->can('void', $expense);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
