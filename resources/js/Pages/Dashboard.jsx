import Art from '@/Components/Art';
import Banner from '@/Components/Banner';
import ConversationLink from '@/Components/ConversationLink';
import EmptyState from '@/Components/EmptyState';
import InterestButton from '@/Components/InterestButton';
import MatchDeck from '@/Components/MatchDeck';
import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import ScoreRing from '@/Components/ScoreRing';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { CameraIcon, ChatBubbleLeftRightIcon, CheckIcon, HeartIcon, MagnifyingGlassIcon, PlusIcon, SparklesIcon } from '@heroicons/react/24/outline';
import { Head, Link, usePage, usePoll } from '@inertiajs/react';

const reviewNotes = {
    pending: 'Our team is reading it now',
    rejected: 'Please update it and send it again',
};

const bannerFor = (profile, matchCount) => {
    if (!profile) {
        return { text: 'Your account is ready.', label: 'Open account settings', href: route('profile.edit') };
    }

    if ((profile.status === 'pending' && profile.identity === 'missing') || (['pending', 'rejected'].includes(profile.status) && profile.identity === 'rejected')) {
        return {
            text: profile.identity === 'missing' ? 'One last step before our team can approve you: show that it is really you.' : 'We need a new picture for your identity check.',
            label: 'Show that it is me',
            href: route('identity-check.show'),
        };
    }

    const editor = route('my-profile.edit');

    return {
        draft: {
            text: 'A few more answers, and our team can read your profile.',
            label: 'Continue my profile',
            href: editor,
        },
        pending: {
            text: 'Our team is reading your profile. We will tell you as soon as it is approved, insha’Allah.',
            label: 'Look over my profile',
            href: editor,
        },
        rejected: { text: 'Our team asked for a small change before others can see you.', label: 'Update my profile', href: editor },
        approved:
            matchCount > 0
                ? {
                      text: `${matchCount} ${matchCount === 1 ? 'person fits' : 'people fit'} well with you right now. Start with a name, and take your time.`,
                      label: 'See all my matches',
                      href: route('members.index'),
                  }
                : {
                      text: 'Nobody reaches a strong score yet. Have a look around, or tell us more about who you look for.',
                      label: 'Browse all members',
                      href: route('members.index'),
                  },
    }[profile.status];
};

const improvements = {
    photo: { label: 'Add a photo of yourself', href: () => `${route('my-profile.edit')}#photos` },
    preferences: { label: 'Say who you are looking for', href: () => route('members.index', { wishes: 1 }) },
    plans: { label: 'Answer the marriage questions', href: () => `${route('my-profile.edit')}#plans` },
    maslak: { label: 'Add your maslak', href: () => `${route('my-profile.edit')}#faith` },
};

const identityNotes = { missing: 'With a photo ID or a selfie', waiting: 'Our team is looking at it', rejected: 'Please send a new picture' };

const pathSteps = ({ status, nextStep, identity }, emailVerified) => [
    { label: 'Confirm your email', note: emailVerified ? 'Done' : 'Open the link we sent you', done: emailVerified },
    { label: 'Create your marriage profile', note: nextStep ? 'Not finished yet' : 'Done', done: !nextStep },
    ...(identity ? [{ label: 'Show that it is you', note: identityNotes[identity], done: identity === 'waiting' }] : []),
    { label: 'Review by our team', note: reviewNotes[status] ?? 'After you finish it' },
    { label: 'Meet your matches', note: 'Once you are approved' },
];

function Strength({ percent, missing, photos }) {
    return (
        <Panel title="Your profile" action={<Link href={route('my-profile.show')} className="link-underline text-primary">Open</Link>}>
            <div className="flex flex-wrap items-center gap-x-5 gap-y-3">
                <ScoreRing score={percent} size="md" />
                <p className="min-w-40 flex-1">{percent === 100 ? 'Complete, masha’Allah. People see the whole of you.' : 'A fuller profile gives people more to talk about.'}</p>
            </div>
            <ul className="mt-3 grid gap-1">
                {missing.map((part) => (
                    <li key={part}>
                        <Link href={improvements[part].href()} className="-mx-2 flex items-center gap-3 rounded-control px-2 py-2 font-semibold text-primary transition hover:bg-surface-alt">
                            <PlusIcon className="size-5 text-accent-dark" aria-hidden="true" />
                            {improvements[part].label}
                        </Link>
                    </li>
                ))}
            </ul>
            {photos.approved + photos.pending > 0 && (
                <p className="mt-auto flex items-center gap-2 border-t border-line pt-3 text-sm">
                    <CameraIcon className="size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                    <span className="grow">
                        {photos.approved} accepted{photos.pending > 0 && `, ${photos.pending} waiting for our team`}. Seen by: {photos.privacy}
                    </span>
                    <Link href={`${route('my-profile.edit')}#photos`} className="link-underline text-primary">
                        Manage
                    </Link>
                </p>
            )}
        </Panel>
    );
}

/** People who wait for a yes or no. The answer is given right here. */
function Admirers({ people, total }) {
    return (
        <Panel title="Interested in you" action={total > people.length && <Link href={route('interests.index')} className="link-underline text-primary">All {total}</Link>}>
            {people.length === 0 && (
                <div className="flex flex-col items-center gap-3 text-center">
                    <Art icon={HeartIcon} couple />
                    <p>Nobody waits for an answer. Send the first interest yourself: they see it straight away.</p>
                </div>
            )}
            <ul className="grid gap-4">
                {people.map((member) => (
                    <li key={member.id} className="flex items-center gap-4 not-first:border-t not-first:border-line not-first:pt-4">
                        <Link href={route('members.show', member.id)} className="shrink-0" aria-label={`Open ${member.firstName}’s profile`}>
                            <ProfileArch gender={member.gender} photoUrl={member.photo?.url} className="h-24 w-18.5 transition hover:-translate-y-0.5" />
                        </Link>
                        <div className="min-w-0 grow">
                            <Link href={route('members.show', member.id)} className="block truncate font-display text-lg font-semibold text-primary">
                                {member.firstName}, {member.age}
                            </Link>
                            <p className="truncate text-sm text-ink/75">
                                {member.occupation}, {member.city}
                            </p>
                            <InterestButton member={member} className="mt-2 gap-x-1 [&_button]:min-h-10 [&_button]:px-3" />
                        </div>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

function LatestMessages({ conversations }) {
    return (
        <Panel title="Messages" action={conversations.length > 0 && <Link href={route('messages.index')} className="link-underline text-primary">Open all</Link>}>
            {conversations.length === 0 ? (
                <div className="flex flex-col items-center gap-3 text-center">
                    <Art icon={ChatBubbleLeftRightIcon} />
                    <p>A private chat opens here as soon as you both say yes.</p>
                </div>
            ) : (
                <ul className="-mx-3 -my-1">
                    {conversations.map((conversation) => (
                        <li key={conversation.id}>
                            <ConversationLink conversation={conversation} />
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

export default function Dashboard({ status, firstName, emailVerified, profile, matches, matchCount, lockedMatches, wishes, photos, admirers, conversations }) {
    const banner = bannerFor(profile, matchCount);
    const isApproved = profile?.status === 'approved';
    const { waiting } = usePage().props;

    // New interests and messages appear by themselves.
    usePoll(20000, { only: ['admirers', 'conversations', 'waiting'] });

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard" />

            <div className="page-body">
                <Banner
                    title={`Assalamu alaikum, ${firstName}`}
                    action={
                        <Link href={banner.href} className="lift btn-accent">
                            {banner.label}
                        </Link>
                    }
                >
                    <p>{banner.text}</p>
                    {profile?.rejectionReason && (
                        <p className="mt-5 rounded-control bg-surface p-4 text-base text-ink">
                            <strong className="block">Note from our team</strong>
                            {profile.rejectionReason}
                        </p>
                    )}
                </Banner>

                {profile && !profile.isVisible && (
                    <p className="notice">
                        Your profile is hidden, so nobody finds you at the moment.{' '}
                        <Link href={route('profile.edit')} className="link-underline text-primary">
                            Show it again
                        </Link>
                    </p>
                )}

                {isApproved && (
                    <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-[auto_1fr]">
                        <div className="grid min-w-0 lg:row-span-2">
                            {matches.length > 0 ? (
                                <MatchDeck matches={matches} locked={lockedMatches} />
                            ) : lockedMatches > 0 ? (
                                <EmptyState
                                    icon={SparklesIcon}
                                    couple
                                    title={`${lockedMatches} ${lockedMatches === 1 ? 'person fits' : 'people fit'} well with you`}
                                    action={
                                        <Link href={route('membership.show')} className="lift btn-accent">
                                            See membership
                                        </Link>
                                    }
                                >
                                    A membership shows you all your matches, and why you fit together.
                                </EmptyState>
                            ) : (
                                <EmptyState
                                    icon={MagnifyingGlassIcon}
                                    couple
                                    title="Meet somebody new"
                                    action={
                                        <Link href={route('members.index')} className="lift btn-primary">
                                            Browse all members
                                        </Link>
                                    }
                                >
                                    Nobody new reaches a strong score today. Look around, or widen what you are looking for.
                                </EmptyState>
                            )}
                        </div>
                        <div className={`grid min-w-0 ${admirers.length > 0 ? 'max-lg:order-first' : ''}`}>
                            <Admirers people={admirers} total={waiting['interests.index'] ?? 0} />
                        </div>
                        <LatestMessages conversations={conversations} />
                    </div>
                )}

                {profile && (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {!isApproved && (
                            <Panel title="Your path">
                                <ol>
                                    {pathSteps(profile, emailVerified).map(({ label, note, done }, index) => (
                                        <li key={label} className="path-step-light" data-done={done || undefined}>
                                            <span className="path-marker">{done ? <CheckIcon className="size-4 stroke-3" aria-hidden="true" /> : index + 1}</span>
                                            <span>
                                                <strong className="block">{label}</strong>
                                                {note}
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            </Panel>
                        )}
                        <Strength {...profile.strength} photos={photos} />
                        {isApproved && (
                            <Panel
                                title="You are looking for"
                                action={<Link href={route('members.index', { wishes: 1 })} className="link-underline text-primary">Change</Link>}
                            >
                                {wishes.length > 0 ? (
                                    <ul className="flex flex-wrap gap-2">
                                        {wishes.map((wish) => (
                                            <li key={wish} className="rounded-control bg-surface-alt px-3 py-2 font-medium">
                                                {wish}
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p>Nothing chosen yet, so we compare people with your own profile. Tell us your wishes and the scores follow them.</p>
                                )}
                            </Panel>
                        )}
                    </div>
                )}
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
