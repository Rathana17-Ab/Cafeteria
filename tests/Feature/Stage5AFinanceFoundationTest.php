<?php

namespace Tests\Feature;

use App\Enums\CounterOwnershipType;
use App\Enums\ExpenseAllocationMethod;
use App\Enums\ExpenseStatus;
use App\Enums\FinancialDirection;
use App\Enums\FinancialTransactionCategory;
use App\Enums\SettlementDirection;
use App\Enums\SettlementStatus;
use App\Enums\SupplierPaymentMethod;
use App\Models\Counter;
use App\Models\CounterSettlement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\SettlementPayment;
use App\Models\User;
use App\Services\AgreementService;
use App\Services\VendorService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Stage5AFinanceFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_models_relationships_money_helpers_and_sandbox_detection_work(): void
    {
        $vendors = app(VendorService::class);
        $agreements = app(AgreementService::class);

        $admin = User::factory()->superAdmin()->create();
        $uniCounter = Counter::create(['name' => 'Uni Kitchen', 'slug' => 'uni-kitchen', 'status' => 'active']);
        $vendor = $vendors->createVendor(['name' => 'Alpha Tea', 'contact_name' => 'Alpha'], $admin);
        $vendorCounter = Counter::create(['name' => 'Alpha Stall', 'slug' => 'alpha-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $agreement = $agreements->createDraft($vendorCounter, $vendor, [
            'title' => 'Alpha Lease 2026',
            'effective_from' => '2026-01-01',
            'fixed_rent_amount' => 15000,
            'commission_type' => 'percentage',
            'commission_rate_bps' => 1000,
        ], $admin);
        $agreement = $agreements->submitForApproval($agreement, $admin);
        $agreement = $agreements->approveAndActivate($agreement, $admin);

        $uniCategory = ExpenseCategory::create([
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'code' => 'utilities',
            'name' => 'Utilities & Power',
        ]);
        $this->assertSame('UTILITIES', $uniCategory->code);
        $this->assertTrue($uniCategory->isUniversityOwned());

        $vendorCategory = ExpenseCategory::create([
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
            'code' => 'packaging',
            'name' => 'Vendor Cups & Straws',
        ]);
        $this->assertTrue($vendorCategory->isVendorOwned());

        $expense = Expense::create([
            'expense_code' => 'EXP-2026-0001',
            'counter_id' => $uniCounter->id,
            'expense_category_id' => $uniCategory->id,
            'allocation_method' => ExpenseAllocationMethod::Direct,
            'title' => 'Monthly Electricity',
            'amount' => 8500,
            'incurred_on' => now()->toDateString(),
            'status' => ExpenseStatus::Approved,
            'recorded_by' => $admin->id,
        ]);
        $this->assertSame(CounterOwnershipType::UniversityOwned, $expense->ownership_type);
        $this->assertNull($expense->vendor_id);

        $settlement = CounterSettlement::create([
            'settlement_code' => 'SET-2026-0001',
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendor->id,
            'business_agreement_id' => $agreement->id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'status' => SettlementStatus::Finalized,
            'gross_sales_amount' => 100000,
            'net_sales_amount' => 100000,
            'wallet_collected_amount' => 60000,
            'khqr_real_collected_amount' => 20000,
            'cash_collected_amount' => 20000,
            'cogs_amount' => 30000,
            'operating_expenses_amount' => 5000,
            'commission_amount' => 10000,
            'fixed_rent_amount' => 15000,
            'net_settlement_amount' => 55000,
            'generated_by' => $admin->id,
        ]);

        $this->assertTrue($settlement->isPayableToVendor());
        $this->assertFalse($settlement->isReceivableFromVendor());
        $this->assertSame(SettlementDirection::ToVendor, $settlement->expectedDirection());
        $this->assertSame(55000, $settlement->remainingSettlementBalanceCents());
        // Vendor Net Income = Net Sales (100000) - COGS (30000) - OpEx (5000) - Rent (15000) - Commission (10000) = 40000
        $this->assertSame(40000, $settlement->vendorRemainingBusinessIncomeCents());
        $this->assertSame(25000, $settlement->universityChargeTotalCents());

        $settlementPayment = SettlementPayment::create([
            'payment_code' => 'SETPAY-2026-0001',
            'counter_settlement_id' => $settlement->id,
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendor->id,
            'direction' => SettlementDirection::ToVendor,
            'amount' => 30000,
            'payment_method' => SupplierPaymentMethod::BankTransfer,
            'recorded_by' => $admin->id,
        ]);

        $ledgerTx = FinancialTransaction::create([
            'transaction_code' => 'FIN-2026-0001',
            'ownership_type' => CounterOwnershipType::VendorOperated,
            'vendor_id' => $vendor->id,
            'counter_id' => $vendorCounter->id,
            'category' => FinancialTransactionCategory::SettlementPayout,
            'direction' => FinancialDirection::Outflow,
            'amount' => 30000,
            'counter_settlement_id' => $settlement->id,
            'settlement_payment_id' => $settlementPayment->id,
            'description' => 'Vendor settlement payout',
            'recorded_by' => $admin->id,
        ]);

        $sandboxPayment = Payment::create([
            'user_id' => $admin->id,
            'method' => Payment::METHOD_KHQR,
            'status' => Payment::STATUS_PAID,
            'amount' => 500,
            'currency' => 'USD',
            'bank_hash' => 'SANDBOX-1234ABCD',
        ]);
        $realPayment = Payment::create([
            'user_id' => $admin->id,
            'method' => Payment::METHOD_KHQR,
            'status' => Payment::STATUS_PAID,
            'amount' => 500,
            'currency' => 'USD',
            'bank_hash' => 'BAKONG-REAL-999',
        ]);

        $this->assertTrue($sandboxPayment->isSandboxSimulated());
        $this->assertFalse($realPayment->isSandboxSimulated());
        $this->assertCount(1, $uniCounter->expenses);
        $this->assertCount(1, $vendorCounter->settlements);
        $this->assertCount(1, $vendor->settlements);
        $this->assertCount(1, $agreement->settlements);
        $this->assertSame($settlementPayment->id, $ledgerTx->settlementPayment?->id);
    }

    public function test_ownership_duplicate_settlement_and_immutability_guards_hold(): void
    {
        $vendors = app(VendorService::class);
        $admin = User::factory()->superAdmin()->create();
        $uniCounter = Counter::create(['name' => 'Uni Bistro', 'slug' => 'uni-bistro', 'status' => 'active']);
        $vendor = $vendors->createVendor(['name' => 'Vendor One', 'contact_name' => 'V1'], $admin);
        $vendorCounter = Counter::create(['name' => 'V1 Stall', 'slug' => 'v1-stall', 'status' => 'active']);
        $vendorCounter = $vendors->assignCounterToVendor($vendorCounter, $vendor);

        $uniCategory = ExpenseCategory::create([
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'code' => 'RENT',
            'name' => 'University Maintenance',
        ]);

        // Cross-owner category rejected on vendor expense
        try {
            Expense::create([
                'expense_code' => 'EXP-BAD',
                'counter_id' => $vendorCounter->id,
                'expense_category_id' => $uniCategory->id,
                'title' => 'Mismatch',
                'amount' => 100,
                'incurred_on' => now()->toDateString(),
            ]);
            $this->fail('Expected DomainException on cross-owner expense category.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Settlement rejected on university-owned counter
        try {
            CounterSettlement::create([
                'settlement_code' => 'SET-BAD',
                'counter_id' => $uniCounter->id,
                'vendor_id' => $vendor->id,
                'period_start' => '2026-06-01',
                'period_end' => '2026-06-30',
            ]);
            $this->fail('Expected DomainException on university counter settlement.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Overlapping non-void settlement rejected, while voided settlement does not block re-generation
        $s1 = CounterSettlement::create([
            'settlement_code' => 'SET-01',
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendor->id,
            'period_start' => '2026-06-01',
            'period_end' => '2026-06-30',
            'net_settlement_amount' => -1000,
        ]);

        try {
            CounterSettlement::create([
                'settlement_code' => 'SET-02',
                'counter_id' => $vendorCounter->id,
                'vendor_id' => $vendor->id,
                'period_start' => '2026-06-15',
                'period_end' => '2026-07-15',
                'net_settlement_amount' => 500,
            ]);
            $this->fail('Expected DomainException on overlapping settlement period.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        // Wrong payment direction rejected (negative net_settlement expects FromVendor)
        try {
            SettlementPayment::create([
                'payment_code' => 'SP-BAD',
                'counter_settlement_id' => $s1->id,
                'counter_id' => $vendorCounter->id,
                'vendor_id' => $vendor->id,
                'direction' => SettlementDirection::ToVendor,
                'amount' => 500,
            ]);
            $this->fail('Expected DomainException for wrong settlement payment direction.');
        } catch (DomainException) {
            $this->addToAssertionCount(1);
        }

        $sp = SettlementPayment::create([
            'payment_code' => 'SP-OK',
            'counter_settlement_id' => $s1->id,
            'counter_id' => $vendorCounter->id,
            'vendor_id' => $vendor->id,
            'direction' => SettlementDirection::FromVendor,
            'amount' => 500,
        ]);

        try {
            $sp->update(['amount' => 400]);
            $this->fail('Expected LogicException on SettlementPayment update.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $tx = FinancialTransaction::create([
            'transaction_code' => 'FIN-01',
            'ownership_type' => CounterOwnershipType::UniversityOwned,
            'counter_id' => $uniCounter->id,
            'category' => FinancialTransactionCategory::OperatingExpense,
            'direction' => FinancialDirection::Outflow,
            'amount' => 1000,
            'description' => 'Power bill',
        ]);

        try {
            $tx->delete();
            $this->fail('Expected LogicException on FinancialTransaction delete.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }
    }
}
