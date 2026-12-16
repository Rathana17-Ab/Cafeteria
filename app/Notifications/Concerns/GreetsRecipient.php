<?php

namespace App\Notifications\Concerns;

use App\Models\User;

/**
 * Greets the recipient by name when we know who they are.
 *
 * Laravel types the recipient as `object`, and a parameter type cannot be
 * narrowed to User without breaking the contract, so the check happens here
 * once instead of in every notification body.
 */
trait GreetsRecipient
{
    protected function nameFor(object $notifiable): string
    {
        return $notifiable instanceof User ? $notifiable->name : '';
    }

    protected function greetingFor(object $notifiable, string $fallback = 'Hello,'): string
    {
        $name = $this->nameFor($notifiable);

        return $name === '' ? $fallback : "Hello {$name},";
    }

    protected function thanksTo(object $notifiable): string
    {
        $name = $this->nameFor($notifiable);

        return 'Thanks for your order'.($name === '' ? '.' : ", {$name}.");
    }

    protected function readyFor(object $notifiable): string
    {
        $name = $this->nameFor($notifiable);

        return 'Your order is ready'.($name === '' ? '!' : ", {$name}!");
    }
}
