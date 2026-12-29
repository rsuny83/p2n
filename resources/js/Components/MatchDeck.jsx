import FitBars from '@/Components/FitBars';
import InterestButton from '@/Components/InterestButton';
import MembershipNote from '@/Components/MembershipNote';
import ProfileArch from '@/Components/ProfileArch';
import SaveButton from '@/Components/SaveButton';
import ScoreRing from '@/Components/ScoreRing';
import { ArrowLeftIcon, ArrowRightIcon, LockClosedIcon, SparklesIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

/** The best matches, one person at a time. Whoever gets an interest leaves the deck and the next one follows. */
export default function MatchDeck({ matches, locked = 0 }) {
    const [position, setPosition] = useState(0);
    const index = Math.min(position, matches.length - 1);
    const match = matches[index];
    const move = (step) => setPosition((index + step + matches.length) % matches.length);

    const arrow = (label, Icon, step) => (
        <button type="button" onClick={() => move(step)} aria-label={label} className="grid size-11 place-items-center rounded-full border border-ink/15 text-primary transition hover:border-primary hover:bg-primary hover:text-surface active:scale-90">
            <Icon className="size-5" aria-hidden="true" />
        </button>
    );

    return (
        <section className="panel grow" aria-labelledby="deck-title">
            <div className="flex items-center justify-between gap-4">
                <h2 id="deck-title" className="text-xl font-semibold text-primary">
                    Chosen for you
                </h2>
                {matches.length > 1 && (
                    <div className="flex items-center gap-2">
                        {arrow('Previous person', ArrowLeftIcon, -1)}
                        <span className="min-w-12 text-center text-sm font-semibold">
                            {index + 1} of {matches.length}
                        </span>
                        {arrow('Next person', ArrowRightIcon, 1)}
                    </div>
                )}
            </div>

            <div key={match.id} aria-live="polite" className="deck-card mt-2 mb-4 grid grow items-center gap-x-8 gap-y-5 sm:grid-cols-[minmax(11rem,16rem)_1fr]">
                <Link href={route('members.show', match.id)} aria-label={`Open ${match.firstName}’s profile`} className="group relative mx-auto block w-full max-w-52 sm:max-w-none">
                    <ProfileArch gender={match.gender} photoUrl={match.photo?.url} className="aspect-[10/13] w-full transition duration-300 group-hover:-translate-y-1" />
                    <ScoreRing score={match.score} size="md" className="absolute end-0 -bottom-3 ring-4 ring-panel" />
                    {match.photo && !match.photo.largeUrl && (
                        <span className="absolute start-0 bottom-0 flex items-center gap-1.5 rounded-control bg-primary-deep/85 px-2.5 py-1.5 text-xs font-semibold text-surface">
                            <LockClosedIcon className="size-3.5 text-accent-light" aria-hidden="true" />
                            Private
                        </span>
                    )}
                </Link>

                <div className="min-w-0">
                    {match.suggestion && (
                        <div className="mb-4 rounded-control bg-surface-alt px-4 py-3">
                            <p className="flex items-center gap-2 font-semibold text-primary">
                                <SparklesIcon className="size-5 text-accent-dark" aria-hidden="true" />
                                Suggested by our team
                            </p>
                            {match.suggestion.note && <p className="mt-1 text-sm break-words">{match.suggestion.note}</p>}
                        </div>
                    )}
                    <h3 className="text-3xl font-semibold text-primary">
                        {match.firstName}, {match.age}
                    </h3>
                    <p className="mt-1">
                        {match.occupation}, {match.city}
                    </p>
                    <FitBars reasons={match.reasons.slice(0, 6)} className="mt-5" />
                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        <InterestButton member={match} />
                        <SaveButton member={match} />
                        <Link href={route('members.show', match.id)} className="link-underline ms-2 text-primary">
                            Open profile
                        </Link>
                        {match.suggestion && (
                            <button
                                type="button"
                                onClick={() => router.delete(route('suggestions.destroy', match.id), { preserveScroll: true, preserveState: true })}
                                className="flex min-h-11 items-center gap-1.5 px-2 font-semibold text-primary"
                            >
                                <XMarkIcon className="size-5" aria-hidden="true" />
                                Not for me
                            </button>
                        )}
                    </div>
                </div>
            </div>

            {matches.length > 1 && (
                <ul className="flex items-end justify-center gap-3 overflow-x-auto border-t border-line pt-4">
                    {matches.map(({ id, firstName, gender, photo }, place) => (
                        <li key={id}>
                            <button type="button" onClick={() => setPosition(place)} aria-label={`Show ${firstName}`} aria-pressed={place === index} className="deck-thumb">
                                <ProfileArch gender={gender} photoUrl={photo?.url} className="h-14 w-11" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {locked > 0 && (
                <MembershipNote className="mt-4">
                    <strong>{locked} more</strong> {locked === 1 ? 'person fits' : 'people fit'} well with you. A membership shows them all.
                </MembershipNote>
            )}
        </section>
    );
}
