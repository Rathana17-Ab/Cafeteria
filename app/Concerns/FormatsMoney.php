<?php

namespace App\Concerns;

use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Exposes minor-unit money columns as formatted currency strings.
 *
 * Each model names the accessor it wants (`formattedTotal`, `formattedPrice`)
 * so the template reads naturally, while the conversion itself stays in one
 * place. The raw attribute stays available for arithmetic.
 */
trait FormatsMoney
{
    /**
     * @return Attribute<string, string>
     */
    protected function money(?string $attribute = null): Attribute
    {
        if ($attribute === null) {
            /** @var Attribute<string, string> $empty */
            $empty = Attribute::make();

            return $empty;
        }

        return Attribute::get(fn (): string => Money::format($this->{$attribute}))
            ->shouldCache();
    }

    /**
     * @return Attribute<string, string>
     */
    protected function signedMoney(?string $attribute = null): Attribute
    {
        if ($attribute === null) {
            /** @var Attribute<string, string> $empty */
            $empty = Attribute::make();

            return $empty;
        }

        return Attribute::get(fn (): string => Money::signed($this->{$attribute}))
            ->shouldCache();
    }
}
