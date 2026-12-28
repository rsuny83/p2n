<?php

namespace App\Models;

use Database\Factories\MosquePartnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A mosque that invites its community with its own link and QR code.
 */
#[Fillable(['name', 'city', 'contact_name', 'contact_email', 'is_active'])]
class MosquePartner extends Model
{
    /** @use HasFactory<MosquePartnerFactory> */
    use HasFactory;

    /** Where the partner somebody was invited by is kept until they register. */
    public const string SessionKey = 'mosque_partner';

    protected static function booted(): void
    {
        static::creating(function (MosquePartner $mosque): void {
            $mosque->code ??= self::freeCode($mosque->name);
        });
    }

    /**
     * The mosque that invited this visitor, as long as its link is switched on.
     */
    public static function invitedBy(?int $id): ?self
    {
        return $id === null ? null : self::where('is_active', true)->find($id);
    }

    public function joinUrl(): string
    {
        return route('join', $this->code);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Readable, because people also type it from a poster.
     */
    private static function freeCode(string $name): string
    {
        $base = Str::slug(Str::limit($name, 40, '', preserveWords: true)) ?: 'mosque';
        $code = $base;

        for ($number = 2; self::where('code', $code)->exists(); $number++) {
            $code = "{$base}-{$number}";
        }

        return $code;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
