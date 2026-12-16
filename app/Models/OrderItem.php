<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use FormatsMoney;

    protected $fillable = ['order_id', 'menu_item_id', 'quantity', 'price', 'customizations'];

    protected $casts = [
        'price' => 'decimal:2',
        'customizations' => 'array',
    ];

    /** Unit price as a currency string, e.g. $7.50. */
    /** @return Attribute<string, string> */
    protected function formattedPrice(): Attribute
    {
        return $this->money('price');
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<MenuItem, $this> */
    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
