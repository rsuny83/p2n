import Art from '@/Components/Art';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import FitBars from '@/Components/FitBars';
import InputError from '@/Components/InputError';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileArch from '@/Components/ProfileArch';
import ScoreRing from '@/Components/ScoreRing';
import SecondaryButton from '@/Components/SecondaryButton';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ChatBubbleBottomCenterTextIcon, ChatBubbleLeftRightIcon, ClockIcon, HeartIcon, MagnifyingGlassIcon, SparklesIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const outcomes = {
    waiting: { label: 'No answer yet', icon: ClockIcon },
    interest: { label: 'Interest sent', icon: HeartIcon },
    mutual: { label: 'In contact, alhamdulillah', icon: ChatBubbleLeftRightIcon },
    declined: { label: 'Not for them', icon: XMarkIcon },
};

function MemberPicker({ members, chosen, search }) {
    const find = (event) => {
        event.preventDefault();
        router.get(route('admin.suggestions.index'), { search: new FormData(event.currentTarget).get('search').trim() }, { preserveState: true });
    };

    return (
        <Panel title="Who are you helping?">
            <form role="search" onSubmit={find} className="control">
                <MagnifyingGlassIcon className="control-icon" aria-hidden="true" />
                <input key={search} type="search" name="search" defaultValue={search} maxLength="60" placeholder="Name, email or town" aria-label="Find a member" className="control-input" />
            </form>
            {members.length === 0 && <p className="mt-4">No approved member matches your search.</p>}
            <ul className="-mx-2 mt-3 grid gap-1">
                {members.map((member) => (
                    <li key={member.id}>
                        <Link
                            href={route('admin.suggestions.index', { member: member.id, ...(search && { search }) })}
                            preserveScroll
                            aria-current={member.id === chosen?.id ? 'true' : undefined}
                            className="flex items-center gap-3 rounded-control p-2 transition hover:bg-surface-alt aria-[current=true]:bg-surface-alt"
                        >
                            <ProfileArch gender={member.gender} photoUrl={member.photoUrl} className="h-14 w-11 shrink-0" />
                            <span className="min-w-0">
                                <strong className="block truncate text-primary">{member.name}</strong>
                                <span className="block truncate text-sm">
                                    {member.age} years, {member.city}
                                </span>
                                <span className="block text-sm text-ink/70">
                                    {member.suggestions === 0 ? 'No suggestions yet' : `${member.suggestions} ${member.suggestions === 1 ? 'suggestion' : 'suggestions'}`}
                                </span>
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

function MatchCard({ match, onSuggest }) {
    return (
        <li className="panel flex flex-col gap-4">
            <div className="flex items-center gap-4">
                <ProfileArch gender={match.gender} photoUrl={match.photoUrl} className="h-24 w-18.5 shrink-0" />
                <div className="min-w-0 grow">
                    <h3 className="truncate text-lg font-semibold text-primary">
                        <Link href={route('admin.reviews.show', match.id)} className="hover:underline">
                            {match.name}
                        </Link>
                    </h3>
                    <p className="truncate text-sm">
                        {match.age} years, {match.city}
                    </p>
                    <p className="truncate text-sm">{match.occupation}</p>
                </div>
                <ScoreRing score={match.score} />
            </div>
            <FitBars reasons={match.reasons.slice(0, 4)} single />
            <button type="button" onClick={onSuggest} className="lift btn-accent mt-auto">
                <SparklesIcon className="size-5" aria-hidden="true" />
                Suggest
            </button>
        </li>
    );
}

function SuggestForm({ member, match, onDone }) {
    const { data, setData, post, processing, errors } = useForm({ member: member.id, match: match.id, note: '' });

    const submit = (event) => {
        event.preventDefault();
        post(route('admin.suggestions.store'), { preserveScroll: true, onSuccess: onDone });
    };

    return (
        <form onSubmit={submit} className="mt-3 grid gap-5">
            <p>Both see each other first on their dashboard and get an email, unless they switched these emails off. They decide themselves.</p>
            <Field
                id="note"
                label="A note for both (optional)"
                hint="Both members read this. Please write nothing private about either of them."
                placeholder="You both value family and live close to each other."
                icon={ChatBubbleBottomCenterTextIcon}
                multiline
                rows={3}
                maxLength={300}
                value={data.note}
                onChange={(event) => setData('note', event.target.value)}
                error={errors.note}
            />
            <InputError message={errors.match} />
            <div className="flex flex-wrap gap-3">
                <PrimaryButton disabled={processing}>Suggest them</PrimaryButton>
                <SecondaryButton onClick={onDone}>Cancel</SecondaryButton>
            </div>
        </form>
    );
}

function Recent({ pairs }) {
    return (
        <Panel title="Latest suggestions">
            {pairs.length === 0 && <p>Nothing suggested yet. What becomes of each suggestion appears here.</p>}
            <ul className="grid gap-x-8 xl:grid-cols-2">
                {pairs.map(({ id, names, sentAt, outcome }) => {
                    const { label, icon: Icon } = outcomes[outcome];

                    return (
                        <li key={id} className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-line py-3">
                            <span className="min-w-0">
                                <strong className="block break-words text-primary">
                                    {names[0]} and {names[1]}
                                </strong>
                                <span className="text-sm text-ink/70">{sentAt}</span>
                            </span>
                            <span className="chip">
                                <Icon className="size-4.5 text-accent-dark" aria-hidden="true" />
                                {label}
                            </span>
                        </li>
                    );
                })}
            </ul>
        </Panel>
    );
}

export default function Index({ search, members, member, matches, recent, status }) {
    const [choice, setChoice] = useState(null);

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Match suggestions</h1>
                    <p>Choose a member, see who fits best, and introduce the two to each other.</p>
                </>
            }
            art={<Art icon={SparklesIcon} couple />}
        >
            <Head title="Match suggestions" />

            <div className="page-body grid-cols-1 items-start lg:grid-cols-[20rem_minmax(0,1fr)]">
                <MemberPicker members={members} chosen={member} search={search} />
                <div className="grid min-w-0 grid-cols-1 gap-4">
                    {member && matches.length > 0 && (
                        <section aria-labelledby="matches-title">
                            <h2 id="matches-title" className="text-xl font-semibold text-primary">
                                Best matches for {member.name}
                            </h2>
                            <ul className="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                                {matches.map((match) => (
                                    <MatchCard key={match.id} match={match} onSuggest={() => setChoice(match)} />
                                ))}
                            </ul>
                        </section>
                    )}
                    {member && matches.length === 0 && (
                        <EmptyState icon={SparklesIcon} couple title={`Nobody left for ${member.name}`}>
                            Everyone suitable was suggested already, or is in contact with this member.
                        </EmptyState>
                    )}
                    {!member && (
                        <EmptyState icon={SparklesIcon} couple title="Start with a member">
                            Members with the fewest suggestions are at the top of the list.
                        </EmptyState>
                    )}
                    <Recent pairs={recent} />
                </div>
            </div>

            <Sheet open={choice !== null} onClose={() => setChoice(null)} icon={SparklesIcon} title={choice ? `Introduce ${member.name} and ${choice.name}?` : 'Introduce'}>
                {choice && <SuggestForm member={member} match={choice} onDone={() => setChoice(null)} />}
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
