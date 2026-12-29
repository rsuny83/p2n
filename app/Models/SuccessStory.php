<?php

namespace App\Models;

use Database\Factories\SuccessStoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A couple who met here, told with their permission.
 */
#[Fillable(['couple', 'city', 'story', 'is_published'])]
class SuccessStory extends Model
{
    /** @use HasFactory<SuccessStoryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleted(fn (SuccessStory $story) => $story->photo === null ? null : Storage::disk('uploads')->delete($story->photo));
    }

    public function photoUrl(): ?string
    {
        return $this->photo === null ? null : asset("uploads/{$this->photo}");
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
