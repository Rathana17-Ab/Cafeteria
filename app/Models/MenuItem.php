<?php

namespace App\Models;

use App\Concerns\FormatsMoney;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MenuItem extends Model
{
    protected $fillable = [
        'category_id',
        'counter_id',
        'name',
        'description',
        'price',
        'image_url',
        'is_available',
        'dietary_tags',
        'prep_minutes',
        'rating_avg',
        'rating_count',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'dietary_tags' => 'array',
        'prep_minutes' => 'integer',
        'rating_avg' => 'decimal:2',
        'rating_count' => 'integer',
    ];

    use FormatsMoney;

    /**
     * Supported dietary filter tags for the client storefront.
     *
     * @return array<string, string>
     */
    public static function dietaryTagLabels(): array
    {
        return [
            'popular' => 'Popular Dishes',
            'healthy' => 'Healthy Choices',
            'vegetarian' => 'Vegetarian',
            'halal' => 'Halal',
            'spicy' => 'Spicy',
            'quick' => 'Quick & Easy',
        ];
    }

    /**
     * Resolve explicit or keyword-inferred dietary tags for seamless filtering.
     *
     * @return list<string>
     */
    public function resolvedDietaryTags(): array
    {
        if (is_array($this->dietary_tags) && $this->dietary_tags !== []) {
            return array_values(array_unique($this->dietary_tags));
        }

        $haystack = strtolower($this->name.' '.($this->description ?? '').' '.($this->category?->name ?? ''));
        $tags = [];

        if (str_contains($haystack, 'veg') || str_contains($haystack, 'salad') || str_contains($haystack, 'mango') || str_contains($haystack, 'coconut') || str_contains($haystack, 'water') || str_contains($haystack, 'juice') || str_contains($haystack, 'coffee')) {
            $tags[] = 'vegetarian';
        }
        if (str_contains($haystack, 'salad') || str_contains($haystack, 'water') || str_contains($haystack, 'juice') || str_contains($haystack, 'grilled') || str_contains($haystack, 'fruit')) {
            $tags[] = 'healthy';
        }
        if (str_contains($haystack, 'halal') || str_contains($haystack, 'chicken') || str_contains($haystack, 'beef') || str_contains($haystack, 'shrimp')) {
            $tags[] = 'halal';
        }
        if (str_contains($haystack, 'spicy') || str_contains($haystack, 'tom yum') || str_contains($haystack, 'chili') || str_contains($haystack, 'curry')) {
            $tags[] = 'spicy';
        }
        if (($this->prep_minutes ?? 8) <= 8 || str_contains($haystack, 'drink') || str_contains($haystack, 'beverage') || str_contains($haystack, 'snack') || str_contains($haystack, 'roll')) {
            $tags[] = 'quick';
        }
        if ((float) ($this->rating_avg ?? 4.6) >= 4.5) {
            $tags[] = 'popular';
        }

        return $tags;
    }

    /** @return BelongsToMany<User, $this> */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorite_menu_items')->withTimestamps();
    }

    /** @return HasMany<MenuItemReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(MenuItemReview::class)->latest();
    }

    /** Price as a currency string, e.g. $7.50. */
    /** @return Attribute<string, string> */
    protected function formattedPrice(): Attribute
    {
        return $this->money('price');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasOne<Recipe, $this> */
    public function recipe(): HasOne
    {
        return $this->hasOne(Recipe::class);
    }
}
