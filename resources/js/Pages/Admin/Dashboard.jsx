import Banner from '@/Components/Banner';
import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import SignUpChart from '@/Components/SignUpChart';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { CameraIcon, CheckBadgeIcon, ChevronRightIcon, ClipboardDocumentCheckIcon, FlagIcon, PencilSquareIcon } from '@heroicons/react/24/outline';
import { Head, Link, usePage } from '@inertiajs/react';

const figures = [
    { key: 'waiting', label: 'Waiting for review', icon: ClipboardDocumentCheckIcon, href: () => route('admin.reviews.index') },
    { key: 'newPhotos', label: 'New photos', icon: CameraIcon, href: () => route('admin.reviews.index') },
    { key: 'reports', label: 'Open reports', icon: FlagIcon, href: () => route('admin.reports.index') },
    { key: 'approved', label: 'Approved members', icon: CheckBadgeIcon, href: () => route('admin.members.index', { show: 'approved' }) },
    { key: 'unfinished', label: 'Unfinished profiles', icon: PencilSquareIcon, href: () => route('admin.members.index', { show: 'draft' }) },
];

export default function Dashboard({ firstName, counts: figuresNow, queue, signUps }) {
    const { auth, waiting } = usePage().props;
    const counts = { ...figuresNow, reports: waiting['admin.reports.index'] ?? 0 };
    const shown = figures.filter(({ key }) => key !== 'reports' || auth.can.manageReports);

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
                    {shown.map(({ key, label, icon: Icon, href }) => {
                        const Tile = href ? Link : 'p';

                        return (
                            <li key={key} className="max-lg:last:odd:col-span-2">
                                <Tile href={href?.()} className={`panel flex h-full items-center gap-4 ${href ? 'lift hover:border-primary' : ''}`}>
                                    <span className="grid size-11 shrink-0 place-items-center rounded-full bg-surface-alt text-accent-dark max-sm:hidden">
                                        <Icon className="size-5.5" aria-hidden="true" />
                                    </span>
                                    <span>
                                        <strong className="block font-display text-3xl font-semibold text-primary">{counts[key]}</strong>
                                        <span className="text-sm">{label}</span>
                                    </span>
                                </Tile>
                            </li>
                        );
                    })}
                </ul>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Panel title="Next in line" action={<Link href={route('admin.reviews.index')} className="link-underline text-primary">See all</Link>}>
                        {queue.length === 0 && <p>The list is empty, alhamdulillah.</p>}
                        <ul className="grid grid-cols-1 gap-1">
                            {queue.map((profile) => (
                                <li key={profile.id}>
                                    <Link
                                        href={route('admin.reviews.show', profile.id)}
                                        className="-mx-3 flex items-center gap-4 rounded-control px-3 py-2.5 transition hover:bg-surface-alt"
                                    >
                                        <ProfileArch gender={profile.gender} photoUrl={profile.photoUrl} className="h-16 w-12.5 shrink-0" />
                                        <span className="min-w-0 grow">
                                            <strong className="block truncate font-display text-lg text-primary">{profile.name}</strong>
                                            <span className="block truncate text-sm">
                                                {profile.age} years, {profile.city}. Sent {profile.submittedAt}
                                            </span>
                                        </span>
                                        <ChevronRightIcon className="size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                    <Panel title="New profiles">
                        <SignUpChart days={signUps} />
                    </Panel>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
