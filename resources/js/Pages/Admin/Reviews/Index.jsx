import Art from '@/Components/Art';
import Pagination from '@/Components/Pagination';
import ProfileArch from '@/Components/ProfileArch';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ChevronRightIcon, ClipboardDocumentCheckIcon } from '@heroicons/react/24/outline';
import { Head, Link } from '@inertiajs/react';

const identityLabels = { missing: 'No identity check yet', waiting: 'Identity check to look at', rejected: 'Waits for a new identity check' };

const filters = { waiting: 'Waiting', approved: 'Approved', rejected: 'Needs a change' };

const emptyTexts = {
    waiting: 'Nothing to review. Everyone has an answer, alhamdulillah.',
    approved: 'No approved profiles yet.',
    rejected: 'No profiles are waiting for a change by the member.',
};

export default function Index({ filter, search, counts, profiles, status }) {
    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Reviews</h1>
                    <p className="mt-1">Members see a profile or photo only after you approve it.</p>
                </>
            }
            art={<Art icon={ClipboardDocumentCheckIcon} />}
        >
            <Head title="Reviews" />

            <div className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}

                <nav aria-label="Filter reviews" className="flex flex-wrap gap-x-7 gap-y-2 border-b border-line">
                    {Object.entries(filters).map(([key, label]) => (
                        <Link
                            key={key}
                            href={route('admin.reviews.index', { show: key, ...(search && { search }) })}
                            aria-current={key === filter ? 'page' : undefined}
                            className="-mb-px border-b-3 border-transparent pb-3 font-semibold transition hover:border-accent aria-[current=page]:border-primary aria-[current=page]:text-primary"
                        >
                            {label} <span className="ms-1 font-normal">{counts[key]}</span>
                        </Link>
                    ))}
                </nav>

                {search && (
                    <p role="status">
                        Results for “{search}”.{' '}
                        <Link href={route('admin.reviews.index')} className="link-underline ms-2 text-primary">
                            Show everyone
                        </Link>
                    </p>
                )}
                {profiles.data.length === 0 && (
                    <p className="py-10 text-center text-lg">{search ? 'Nobody in this list matches your search.' : emptyTexts[filter]}</p>
                )}

                <ul className="grid gap-3 lg:grid-cols-2 xl:grid-cols-3">
                    {profiles.data.map((profile) => (
                        <li key={profile.id}>
                            <Link
                                href={route('admin.reviews.show', profile.id)}
                                className="lift flex items-center h-full gap-4 rounded-card border border-line shadow-box bg-panel p-4 hover:border-primary"
                            >
                                <ProfileArch gender={profile.gender} photoUrl={profile.photoUrl} className="h-20 w-16 shrink-0" />
                                <span className="min-w-0 grow">
                                    <strong className="block truncate font-display text-lg text-primary">{profile.name}</strong>
                                    {profile.age} years, {profile.city}
                                    <span className="block text-sm text-ink/70">Sent {profile.submittedAt}</span>
                                    {profile.identity && <span className="block text-sm font-semibold">{identityLabels[profile.identity]}</span>}
                                </span>
                                {profile.newPhotos > 0 && (
                                    <span className="shrink-0 text-sm font-semibold">
                                        {profile.newPhotos} new {profile.newPhotos === 1 ? 'photo' : 'photos'}
                                    </span>
                                )}
                                <ChevronRightIcon className="size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>

                <Pagination paginator={profiles} />
            </div>
        </AuthenticatedLayout>
    );
}
