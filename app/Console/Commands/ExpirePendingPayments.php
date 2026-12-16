<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

class ExpirePendingPayments extends Command
{
    protected $signature = 'payments:expire';

    protected $description = 'Expire overdue pending Bakong KHQR bills and cancel their unreleased orders';

    public function handle(PaymentService $payments): int
    {
        $expired = $payments->expireOverduePayments();

        $this->info("Expired {$expired} overdue pending payment(s).");

        return self::SUCCESS;
    }
}
