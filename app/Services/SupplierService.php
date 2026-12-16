<?php

namespace App\Services;

use App\Enums\CounterOwnershipType;
use App\Enums\SupplierStatus;
use App\Models\Supplier;
use App\Models\User;
use DomainException;
use Illuminate\Support\Str;

/**
 * Manages supplier profiles strictly within university or independent vendor ownership boundaries.
 */
class SupplierService
{
    public function __construct(
        private readonly InventoryService $inventory,
    ) {}

    /**
     * Register a new supplier owned exclusively by the university or a specific vendor.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSupplier(
        CounterOwnershipType $ownership,
        ?int $vendorId,
        array $data,
        ?User $actor = null,
    ): Supplier {
        if ($ownership === CounterOwnershipType::VendorOperated && $vendorId === null) {
            throw new DomainException('A vendor-operated supplier must belong to a vendor.');
        }

        $code = isset($data['supplier_code']) && trim((string) $data['supplier_code']) !== ''
            ? Str::upper(trim((string) $data['supplier_code']))
            : $this->inventory->nextSequentialCode(Supplier::class, 'supplier_code', 'SUP', 4);

        if (Supplier::query()->where('supplier_code', $code)->exists()) {
            throw new DomainException("Supplier code '{$code}' already exists.");
        }

        $status = $data['status'] ?? SupplierStatus::Active;
        if (is_string($status)) {
            $status = SupplierStatus::from($status);
        }

        return Supplier::create([
            'supplier_code' => $code,
            'ownership_type' => $ownership,
            'vendor_id' => $ownership === CounterOwnershipType::VendorOperated ? $vendorId : null,
            'name' => trim((string) ($data['name'] ?? '')),
            'contact_name' => $this->nullableTrim($data['contact_name'] ?? null),
            'email' => $this->nullableTrim($data['email'] ?? null),
            'phone' => $this->nullableTrim($data['phone'] ?? null),
            'address' => $this->nullableTrim($data['address'] ?? null),
            'tax_id' => $this->nullableTrim($data['tax_id'] ?? null),
            'payment_terms_days' => max(0, (int) ($data['payment_terms_days'] ?? 30)),
            'status' => $status,
            'notes' => $this->nullableTrim($data['notes'] ?? null),
            'created_by' => $actor?->id,
        ]);
    }

    /**
     * Update an existing supplier's commercial details without mutating ownership.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSupplier(Supplier $supplier, array $data): Supplier
    {
        $code = isset($data['supplier_code']) && trim((string) $data['supplier_code']) !== ''
            ? Str::upper(trim((string) $data['supplier_code']))
            : $supplier->supplier_code;

        if ($code !== $supplier->supplier_code
            && Supplier::query()->where('supplier_code', $code)->whereKeyNot($supplier->id)->exists()) {
            throw new DomainException("Supplier code '{$code}' already exists.");
        }

        $status = $data['status'] ?? $supplier->status;
        if (is_string($status)) {
            $status = SupplierStatus::from($status);
        }

        $supplier->update([
            'supplier_code' => $code,
            'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $supplier->name,
            'contact_name' => array_key_exists('contact_name', $data)
                ? $this->nullableTrim($data['contact_name'])
                : $supplier->contact_name,
            'email' => array_key_exists('email', $data)
                ? $this->nullableTrim($data['email'])
                : $supplier->email,
            'phone' => array_key_exists('phone', $data)
                ? $this->nullableTrim($data['phone'])
                : $supplier->phone,
            'address' => array_key_exists('address', $data)
                ? $this->nullableTrim($data['address'])
                : $supplier->address,
            'tax_id' => array_key_exists('tax_id', $data)
                ? $this->nullableTrim($data['tax_id'])
                : $supplier->tax_id,
            'payment_terms_days' => array_key_exists('payment_terms_days', $data)
                ? max(0, (int) $data['payment_terms_days'])
                : $supplier->payment_terms_days,
            'status' => $status,
            'notes' => array_key_exists('notes', $data)
                ? $this->nullableTrim($data['notes'])
                : $supplier->notes,
        ]);

        return $supplier->fresh() ?? $supplier;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
