<?php

namespace App\Notifications;

use App\Enums\WalletTransactionType;
use App\Models\WalletTransaction;
use App\Notifications\Concerns\GreetsRecipient;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WalletTransactionNotification extends Notification implements ShouldQueue
{
    use GreetsRecipient, Queueable, RespectsNotificationPreferences;

    public function __construct(public readonly WalletTransaction $transaction) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->resolveChannels($notifiable, 'payment', transactional: true);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $credited = $this->transaction->type === WalletTransactionType::Credit;

        return [
            'category' => 'payment',
            'title' => $credited ? 'Wallet Credited' : 'Wallet Payment',
            'wallet_transaction_id' => $this->transaction->id,
            'type' => $this->transaction->type->value,
            'amount' => $this->transaction->formatted_amount,
            'balance_after' => $this->transaction->formatted_balance_after,
            'message' => $credited
                ? "Wallet topped up by {$this->transaction->formatted_amount}"
                : "Spent {$this->transaction->formatted_amount}",
            'url' => route('wallet.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $credited = $this->transaction->type === WalletTransactionType::Credit;

        return (new MailMessage)
            ->subject($credited ? 'Wallet topped up' : 'Wallet payment')
            ->greeting($this->greetingFor($notifiable))
            ->line($credited
                ? "{$this->transaction->formatted_amount} was added to your wallet."
                : "{$this->transaction->formatted_amount} was deducted from your wallet.")
            ->line("Your balance is now {$this->transaction->formatted_balance_after}.")
            ->action('View wallet', route('wallet.index'));
    }
}
