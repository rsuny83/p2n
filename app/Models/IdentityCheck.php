<?php

namespace App\Models;

use App\Enums\IdentityKind;
use App\Enums\IdentityStatus;
use Database\Factories\IdentityCheckFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The picture that shows who a member is. It is encrypted, only the team can
 * open it, and it is deleted as soon as the team has decided.
 */
class IdentityCheck extends Model
{
    /** @use HasFactory<IdentityCheckFactory> */
    use HasFactory;

    private const string Disk = 'identity';

    /**
     * A new picture changes the version of the profile that the team is reading.
     *
     * @var list<string>
     */
    protected $touches = ['profile'];

    protected static function booted(): void
    {
        static::deleting(fn (IdentityCheck $check) => $check->removeFile());
    }

    /**
     * Keep a new picture in place of the one before.
     */
    public static function send(Profile $profile, IdentityKind $kind, UploadedFile $picture): self
    {
        $path = Str::uuid().'.enc';
        Storage::disk(self::Disk)->put($path, Crypt::encryptString($picture->getContent()));

        $check = $profile->identityCheck ?? $profile->identityCheck()->make();
        $oldPath = $check->path;
        $check->forceFill([
            'kind' => $kind,
            'status' => IdentityStatus::Waiting,
            'path' => $path,
            'note' => null,
            'decided_at' => null,
            'decided_by' => null,
        ])->save();

        if ($oldPath !== null) {
            Storage::disk(self::Disk)->delete($oldPath);
        }

        return $check;
    }

    public function picture(): ?string
    {
        return $this->path !== null && Storage::disk(self::Disk)->exists($this->path)
            ? Crypt::decryptString(Storage::disk(self::Disk)->get($this->path))
            : null;
    }

    public function decide(IdentityStatus $status, User $reviewer, ?string $note): void
    {
        $this->forceFill([
            'status' => $status,
            'note' => $status === IdentityStatus::Rejected ? $note : null,
            'decided_at' => now(),
            'decided_by' => $reviewer->id,
        ])->save();
    }

    /**
     * Nobody needs the picture any more after the decision.
     */
    public function forgetPicture(): void
    {
        $this->removeFile();
        $this->forceFill(['path' => null])->save();
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => IdentityKind::class, 'status' => IdentityStatus::class, 'decided_at' => 'datetime'];
    }

    private function removeFile(): void
    {
        if ($this->path !== null) {
            Storage::disk(self::Disk)->delete($this->path);
        }
    }
}
