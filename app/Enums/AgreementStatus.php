<?php

namespace App\Enums;

/**
 * Lifecycle state of a vendor-counter business agreement.
 */
enum AgreementStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Pending Approval',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Terminated => 'Terminated',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'status-badge status-tone-emerald',
            self::PendingApproval => 'status-badge status-tone-amber status-badge--live',
            self::Draft => 'status-badge status-tone-indigo',
            self::Expired => 'status-badge status-tone-neutral',
            self::Terminated => 'status-badge status-tone-rose',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::PendingApproval], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingApproval, self::Active, self::Terminated],
            self::PendingApproval => [self::Draft, self::Active, self::Terminated],
            self::Active => [self::Expired, self::Terminated],
            self::Expired, self::Terminated => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
