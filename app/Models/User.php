<?php

namespace App\Models;

use App\Services\Memberships;
use App\Settings\MembershipSettings;
use Closure;
use Cmgmyr\Messenger\Models\Thread;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;
use Multicaret\Acquaintances\Models\InteractionRelation;
use Multicaret\Acquaintances\Traits\CanFavorite;
use Multicaret\Acquaintances\Traits\Friendable;
use Spatie\Permission\Traits\HasRoles;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Billable, CanFavorite, Friendable, HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        // The check was about the name before.
        static::updated(fn (User $user) => $user->wasChanged('name') ? $user->profile()->first()?->identityCheck()->first()?->delete() : null);

        static::deleting(function (User $user): void {
            app(Memberships::class)->endFor($user);
            $user->subscriptions()->get()->each(function (Subscription $subscription): void {
                $subscription->items()->delete();
                $subscription->delete();
            });

            $user->notifications()->delete();
            DatabaseNotification::where('data->about', $user->id)->delete();

            // Through the model, so that the photo files go too.
            $user->profile()->first()?->delete();

            // These have no foreign key to the user. Messages go with their conversation.
            $user->findFriendships()->delete();
            InteractionRelation::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->delete();
            Thread::whereHas('participants', fn ($participants) => $participants->where('user_id', $user->id))->forceDelete();
        });
    }

    /**
     * The only name other members see.
     */
    public function firstName(): string
    {
        return Str::before(trim($this->name), ' ');
    }

    /**
     * Whether everything is open to this member. While payments are closed, it is for everybody.
     */
    public function isFullMember(): bool
    {
        return ! app(MembershipSettings::class)->is_required || $this->subscribed();
    }

    public function notifyLater(Notification $notification): void
    {
        self::sendLater(fn () => $this->notify($notification));
    }

    /**
     * Send an email after the page has been answered, so nobody waits for the mail server. A failed one is only logged.
     */
    public static function sendLater(Closure $send): void
    {
        defer(function () use ($send): void {
            try {
                $send();
            } catch (TransportExceptionInterface $exception) {
                report($exception);
            }
        });
    }

    /**
     * Take what is behind the bell about somebody away, because its links no longer work.
     */
    public function forgetNoticesAbout(User $member): void
    {
        $this->notifications()->where('data->about', $member->id)->delete();
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->hasRole('super-admin') => 'Super admin',
            $this->hasRole('admin') => 'Admin',
            default => 'Member',
        };
    }

    /**
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * The mosque whose link or QR code brought this member here.
     *
     * @return BelongsTo<MosquePartner, $this>
     */
    public function mosquePartner(): BelongsTo
    {
        return $this->belongsTo(MosquePartner::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
