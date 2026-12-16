<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The wallet statement is the only place a student can see why their balance is
 * what it is, so these cover both what it shows and whose money it will not show.
 */
class WalletStatementTest extends TestCase
{
    use RefreshDatabase;

    private function student(int $balance = 0): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Wallet::create(['user_id' => $user->id, 'balance' => $balance]);

        return $user;
    }

    private function entry(User $user, WalletTransactionType $type, float $amount, string $description): WalletTransaction
    {
        return WalletTransaction::create([
            'wallet_id' => $user->wallet->id,
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
            'balance_after' => $amount,
        ]);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('wallet.index'))->assertRedirect(route('login'));
    }

    public function test_it_shows_the_current_balance(): void
    {
        $user = $this->student(4250);

        $this->actingAs($user)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('$42.50');
    }

    public function test_a_user_without_a_wallet_still_gets_a_statement(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->assertNull($user->wallet);

        $this->actingAs($user)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('$0.00');

        $this->assertNotNull($user->fresh()->wallet);
    }

    public function test_it_lists_every_movement_on_the_ledger(): void
    {
        $user = $this->student(3000);

        $this->entry($user, WalletTransactionType::Credit, 3000, 'Opening balance');
        $this->entry($user, WalletTransactionType::Debit, 1250, 'Order #ORD-ABC123');

        $this->actingAs($user)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('Opening balance')
            ->assertSee('Order #ORD-ABC123')
            ->assertSee('ORD-ABC123');
    }

    public function test_it_never_shows_another_students_ledger(): void
    {
        $user = $this->student(1000);
        $other = $this->student(1000);

        $this->entry($user, WalletTransactionType::Credit, 1000, 'Mine');
        $this->entry($other, WalletTransactionType::Credit, 1000, 'Somebody elses top up');

        $this->actingAs($user)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Somebody elses top up');
    }

    public function test_the_type_filter_narrows_the_statement(): void
    {
        $user = $this->student(3000);

        $this->entry($user, WalletTransactionType::Credit, 3000, 'Opening balance');
        $this->entry($user, WalletTransactionType::Debit, 1250, 'Order #ORD-ABC123');

        $this->actingAs($user)
            ->get(route('wallet.index', ['type' => 'debit']))
            ->assertOk()
            ->assertSee('Order #ORD-ABC123')
            ->assertDontSee('Opening balance');
    }

    public function test_an_unknown_type_filter_shows_the_whole_ledger(): void
    {
        $user = $this->student(3000);

        $this->entry($user, WalletTransactionType::Credit, 3000, 'Opening balance');
        $this->entry($user, WalletTransactionType::Debit, 1250, 'Order #ORD-ABC123');

        $this->actingAs($user)
            ->get(route('wallet.index', ['type' => 'nonsense']))
            ->assertOk()
            ->assertSee('Opening balance')
            ->assertSee('Order #ORD-ABC123');
    }

    public function test_the_ledger_is_paginated(): void
    {
        $user = $this->student(0);

        foreach (range(1, 25) as $index) {
            $this->entry($user, WalletTransactionType::Credit, 100, 'Top up '.$index);
        }

        $response = $this->actingAs($user)->get(route('wallet.index'))->assertOk();

        $this->assertCount(20, $response->viewData('transactions')->items());

        // Newest first, so the first page runs from 25 down to 6.
        $response->assertSee('Top up 25');
        $response->assertDontSee('Top up 5');
    }
}
