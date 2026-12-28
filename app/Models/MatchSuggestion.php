<?php

namespace App\Models;

use Database\Factories\MatchSuggestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Somebody the team recommends to a member. Both people get one, each about the other.
 */
class MatchSuggestion extends Model
{
    /** @use HasFactory<MatchSuggestionFactory> */
    use HasFactory;

    /**
     * Recommend two people to each other.
     */
    public static function introduce(Profile $one, Profile $two, User $by, ?string $note): void
    {
        DB::transaction(function () use ($one, $two, $by, $note): void {
            foreach ([[$one, $two], [$two, $one]] as [$receiver, $suggested]) {
                (new self)->forceFill([
                    'profile_id' => $receiver->id,
                    'suggested_profile_id' => $suggested->id,
                    'suggested_by' => $by->id,
                    'note' => $note,
                ])->save();
            }
        });
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function suggestedProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'suggested_profile_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['dismissed_at' => 'datetime'];
    }
}
