import ProfileArch from '@/Components/ProfileArch';
import SaveButton from '@/Components/SaveButton';
import ScoreRing from '@/Components/ScoreRing';
import { HeartIcon, LockClosedIcon } from '@heroicons/react/24/solid';
import { Link } from '@inertiajs/react';

const interestNotes = { sent: 'Interest sent', received: 'Interested in you', mutual: 'Mutual interest' };

/** One person in a list. The whole card opens the profile, except for the buttons
 * passed as children. A narrow card uses smaller text and keeps to the essentials. */
export default function MemberCard({ member, children }) {
    const { id, firstName, gender, age, city, occupation, practice, photo, score, interest } = member;
    const note = interestNotes[interest];

    return (
        <article className="group @container relative flex flex-col rounded-card border border-line shadow-box bg-panel p-3 transition hover:-translate-y-1 hover:border-primary hover:shadow-xl hover:shadow-primary-deep/10">
            <div className="relative">
                <ProfileArch
                    gender={gender}
                    photoUrl={photo?.url}
                    className="mx-auto aspect-[10/13] w-full max-w-56 transition duration-300 group-hover:-translate-y-1"
                />
                {score !== null && <ScoreRing score={score} size="fit" className="absolute end-0 -bottom-3 ring-3 ring-panel" />}
                <SaveButton member={member} className="absolute end-0 top-0 z-1 @max-[13rem]:size-9" />
                {photo && !photo.largeUrl && (
                    <span className="absolute start-0 bottom-0 flex items-center gap-1.5 rounded-control bg-primary-deep/85 p-1.5 text-xs font-semibold text-surface">
                        <LockClosedIcon className="size-3.5 text-accent-light" aria-hidden="true" />
                        <span className="@max-[13rem]:sr-only">Private</span>
                    </span>
                )}
            </div>
            <h2 className="mt-4 text-base font-semibold text-primary @min-[13rem]:text-xl">
                <Link href={route('members.show', id)} className="after:absolute after:inset-0 after:rounded-card">
                    {firstName}, {age}
                </Link>
            </h2>
            <p className="truncate text-sm">{city}</p>
            <p className="mt-2 border-t border-line pt-2 text-xs text-ink/75 @min-[13rem]:text-sm">
                <span className="block truncate">{occupation}</span>
                <span className="block truncate">{practice}</span>
            </p>
            {children ? (
                <div className="relative z-1 mt-auto pt-3">{children}</div>
            ) : (
                note && (
                    <p className="mt-2 flex items-center gap-1.5 text-xs font-semibold text-primary">
                        <HeartIcon className="size-4 text-accent-dark" aria-hidden="true" />
                        {note}
                    </p>
                )
            )}
        </article>
    );
}
