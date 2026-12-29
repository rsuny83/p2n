<?php

namespace App\Models;

use Database\Factories\DiscountCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A code for a lower first payment.
 */
#[Fillable(['code', 'percent', 'is_active', 'last_day', 'maximum_uses'])]
class DiscountCode extends Model
{
    /** @use HasFactory<DiscountCodeFactory> */
    use HasFactory;

    /**
     * The code as a member typed it, if it can be used today.
     */
    public static function usable(string $text): ?self
    {
        $code = self::withCount('subscriptions')->firstWhere('code', self::clean($text));

        return $code !== null && $code->problem() === null ? $code : null;
    }

    public static function clean(string $text): string
    {
        return Str::upper(Str::squish($text));
    }

    /**
     * Why the code does not work at the moment. Needs the count of its subscriptions.
     */
    public function problem(): ?string
    {
        return match (true) {
            ! $this->is_active => 'Switched off',
            $this->last_day?->endOfDay()->isPast() ?? false => 'Expired',
            $this->maximum_uses !== null && $this->subscriptions_count >= $this->maximum_uses => 'Used up',
            default => null,
        };
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_day' => 'date'];
    }
}
