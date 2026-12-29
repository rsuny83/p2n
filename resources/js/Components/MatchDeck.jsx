import Deck from '@/Components/Deck';
import FitBars from '@/Components/FitBars';
import InterestButton from '@/Components/InterestButton';
import MembershipNote from '@/Components/MembershipNote';
import ProfileArch from '@/Components/ProfileArch';
import SaveButton from '@/Components/SaveButton';
import ScoreRing from '@/Components/ScoreRing';
import { LockClosedIcon, SparklesIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { Link, router } from '@inertiajs/react';

/** The best matches, one person at a time. Whoever gets an interest leaves the deck and the next one follows. */
export default function MatchDeck({ matches, locked = 0 }) {
    return (
        <Deck
            title="Chosen for you"
            people={matches}
            thumb={({ firstName, photo }) => ({ name: firstName, photoUrl: photo?.url })}
            footer={
                locked > 0 && (
                    <MembershipNote className="mt-4">
                        <strong>{locked} more</strong> {locked === 1 ? 'person fits' : 'people fit'} well with you. A membership shows them all.
                    </MembershipNote>
                )
            }
        >
            {(match) => (
                <>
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
                </>
            )}
        </Deck>
    );
}
