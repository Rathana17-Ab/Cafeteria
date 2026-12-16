<?php

namespace App\Enums;

/**
 * The life of an order.
 *
 * A confirmed order is pending, the counter works it through preparing and
 * ready, and it ends up completed or cancelled. Modelling that as an enum rather
 * than a column of strings means the legal moves live in one place instead of
 * being re-spelled in every controller and view.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Preparing => 'indigo',
            self::Ready => 'cyan',
            self::Completed => 'emerald',
            self::Cancelled => 'rose',
        };
    }

    public function badgeClass(): string
    {
        $live = $this->isInFlight() ? ' status-badge--live' : '';

        return "status-badge status-tone-{$this->tone()}{$live}";
    }

    /**
     * Orders still being worked on. These are the ones a counter acts on.
     */
    public function isInFlight(): bool
    {
        return in_array($this, [self::Pending, self::Preparing, self::Ready], true);
    }

    /** Orders that will never change again. */
    public function isSettled(): bool
    {
        return ! $this->isInFlight();
    }

    /**
     * Whether money actually changed hands for this order.
     *
     * Cancelled orders are excluded so revenue reporting cannot count them.
     */
    public function countsAsRevenue(): bool
    {
        return $this === self::Completed;
    }

    /**
     * The moves a counter is allowed to make from here.
     *
     * Forward skips are permitted: a counter holding two orders at once may
     * finish one straight from pending if the food is already plated. Going
     * backwards, or reviving a settled order, is not.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Ready, self::Completed, self::Cancelled],
            self::Preparing => [self::Ready, self::Completed, self::Cancelled],
            self::Ready => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
