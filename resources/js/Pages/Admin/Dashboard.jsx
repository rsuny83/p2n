import Art from '@/Components/Art';
import Banner from '@/Components/Banner';
import EmptyState from '@/Components/EmptyState';
import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import ReviewDeck from '@/Components/ReviewDeck';
import SignUpChart from '@/Components/SignUpChart';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    BuildingLibraryIcon,
    CameraIcon,
    CheckBadgeIcon,
    ChevronRightIcon,
    ClipboardDocumentCheckIcon,
    FlagIcon,
    PencilSquareIcon,
    ShieldCheckIcon,
} from '@heroicons/react/24/outline';
import { Head, Link, usePage, usePoll } from '@inertiajs/react';

const figures = [
    { key: 'waiting', label: 'Waiting for review', icon: ClipboardDocumentCheckIcon, href: () => route('admin.reviews.index') },
    { key: 'newPhotos', label: 'New photos', icon: CameraIcon, href: () => route('admin.reviews.index') },
    { key: 'reports', label: 'Open reports', icon: FlagIcon, href: () => route('admin.reports.index'), needs: 'manageReports' },
    { key: 'approved', label: 'Approved members', icon: CheckBadgeIcon, href: () => route('admin.members.index', { show: 'approved' }), needs: 'manageMembers' },
    { key: 'unfinished', label: 'Unfinished profiles', icon: PencilSquareIcon, href: () => route('admin.members.index', { show: 'draft' }), needs: 'manageMembers' },
];

const statusLabels = { draft: 'Unfinished', pending: 'In review', approved: 'Approved', rejected: 'Needs a change', suspended: 'Suspended' };

const row = '-mx-3 flex items-center gap-3 rounded-control px-3 py-2.5 transition hover:bg-surface-alt';

const seeAll = (href, label = 'See all') => (
    <Link href={href} className="link-underline text-primary">
        {label}
    </Link>
);

function OpenReports({ reports, total }) {
    return (
        <Panel title="Open reports" action={total > 0 && seeAll(route('admin.reports.index'), total > reports.length ? `All ${total}` : 'Open')}>
            {reports.length === 0 && (
                <div className="flex flex-col items-center gap-3 text-center">
                    <Art icon={ShieldCheckIcon} />
                    <p>Nobody has a complaint. Everything is calm, alhamdulillah.</p>
                </div>
            )}
            <ul className="-my-1">
                {reports.map(({ id, reason, member, sentAt }) => (
                    <li key={id}>
                        <Link href={route('admin.reports.index')} className={row}>
                            <span className="grid size-10 shrink-0 place-items-center rounded-full bg-danger/10 text-danger">
                                <FlagIcon className="size-5" aria-hidden="true" />
                            </span>
                            <span className="min-w-0 grow">
                                <strong className="block truncate text-primary">{member}</strong>
                                <span className="block text-sm">{reason}</span>
                                <span className="block text-sm text-ink/70">{sentAt}</span>
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

function NewestMembers({ people }) {
    return (
        <Panel title="Just joined" action={people.length > 0 && seeAll(route('admin.members.index'))}>
            {people.length === 0 && <p>Nobody has registered yet. Share the link of a mosque to welcome the first members.</p>}
            <ul className="-my-1">
                {people.map(({ id, name, email, gender, photoUrl, age, city, status, joinedAt }) => (
                    <li key={id}>
                        <Link href={route('admin.members.index', { search: email })} className={row}>
                            <ProfileArch gender={gender} photoUrl={photoUrl} className="h-14 w-11 shrink-0" />
                            <span className="min-w-0 grow">
                                <strong className="block truncate text-primary">{name}</strong>
                                <span className="block truncate text-sm">
                                    {age} years, {city}
                                </span>
                                <span className="block text-sm text-ink/70">{joinedAt}</span>
                            </span>
                            <span className="tag shrink-0">{statusLabels[status]}</span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}

function Mosques({ mosques }) {
    const highest = Math.max(...mosques.map(({ joined }) => joined), 1);

    return (
        <Panel title="Members through mosques" action={seeAll(route('admin.mosques.index'), 'Mosque partners')}>
            {mosques.length === 0 && (
                <div className="flex grow flex-col items-center justify-center gap-3 text-center">
                    <Art icon={BuildingLibraryIcon} />
                    <p>Nobody has joined with a mosque link yet. Hand out the leaflets to get started.</p>
                </div>
            )}
            <ol className="grid gap-4">
                {mosques.map(({ id, name, city, joined }) => (
                    <li key={id}>
                        <p className="flex items-baseline justify-between gap-4">
                            <span className="min-w-0 truncate">
                                <strong className="text-primary">{name}</strong>, {city}
                            </span>
                            <strong className="font-display text-lg text-primary">{joined}</strong>
                        </p>
                        <span className="fit-bar" style={{ '--fit': (joined / highest) * 100 }} aria-hidden="true" />
                    </li>
                ))}
            </ol>
        </Panel>
    );
}

export default function Dashboard({ status, firstName, counts: figuresNow, queue, reports, newest, mosques, signUps }) {
    const { auth, waiting } = usePage().props;
    const openReports = waiting['admin.reports.index'] ?? 0;
    const counts = { ...figuresNow, reports: openReports };

    // New profiles and reports appear by themselves.
    usePoll(20000, { only: ['counts', 'queue', 'reports', 'newest', 'waiting'] });

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard" />

            <div className="page-body">
                <Banner
                    title={`Assalamu alaikum, ${firstName}`}
                    action={
                        <Link href={route('admin.reviews.index')} className="lift btn-accent">
                            Open reviews
                        </Link>
                    }
                >
                    <p>
                        {counts.waiting === 0
                            ? 'Everyone has an answer. Nothing is waiting for you.'
                            : `${counts.waiting} ${counts.waiting === 1 ? 'member is' : 'members are'} waiting to hear from you.`}
                    </p>
                </Banner>

                <ul className="grid grid-cols-2 gap-4 lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none">
                    {figures
                        .filter(({ needs }) => !needs || auth.can[needs])
                        .map(({ key, label, icon: Icon, href }) => (
                            <li key={key} className="max-lg:last:odd:col-span-2">
                                <Link href={href()} className="panel lift flex h-full items-center gap-4 hover:border-primary">
                                    <span className="grid size-11 shrink-0 place-items-center rounded-full bg-surface-alt text-accent-dark max-sm:hidden">
                                        <Icon className="size-5.5" aria-hidden="true" />
                                    </span>
                                    <span className="grow">
                                        <strong className="block font-display text-3xl font-semibold text-primary">{counts[key]}</strong>
                                        <span className="text-sm">{label}</span>
                                    </span>
                                    <ChevronRightIcon className="size-5 shrink-0 text-accent-dark max-xl:hidden" aria-hidden="true" />
                                </Link>
                            </li>
                        ))}
                </ul>

                <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-[auto_1fr]">
                    <div className="grid min-w-0 lg:row-span-2">
                        {queue.length > 0 ? (
                            <ReviewDeck profiles={queue} />
                        ) : (
                            <EmptyState icon={ClipboardDocumentCheckIcon} couple title="Nobody is waiting">
                                New profiles appear here by themselves, so you can read and approve them.
                            </EmptyState>
                        )}
                    </div>
                    {auth.can.manageReports && <OpenReports reports={reports} total={openReports} />}
                    {auth.can.manageMembers && <NewestMembers people={newest} />}
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Panel title="New profiles">
                        <SignUpChart days={signUps} />
                    </Panel>
                    {auth.can.manageMosques && <Mosques mosques={mosques} />}
                </div>
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
