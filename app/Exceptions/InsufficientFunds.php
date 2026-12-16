<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a charge would take a wallet below zero.
 *
 * A domain failure rather than a validation error: the request was well formed,
 * the account is simply short. Callers decide whether to answer with a redirect
 * or a 422.
 */
class InsufficientFunds extends RuntimeException
{
    public function __construct(
        public readonly float $required = 0.0,
        public readonly float $available = 0.0,
    ) {
        parent::__construct('Insufficient wallet balance.');
    }

    public static function for(float $required, float $available): self
    {
        return new self($required, $available);
    }
}
