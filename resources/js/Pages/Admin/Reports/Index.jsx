import Art from '@/Components/Art';
import EmptyState from '@/Components/EmptyState';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { CheckCircleIcon, FlagIcon, InboxIcon, ShieldCheckIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';

function Report({ report, isOpen }) {
    const { id, reason, details, reporter, member, aboutMember, sentAt, teamNote } = report;
    const { data, setData, put, processing, errors } = useForm({ team_note: '' });

    const close = (event) => {
        event.preventDefault();
        put(route('admin.reports.update', id), { preserveScroll: true });
    };

    return (
        <li className="panel grid gap-5 lg:grid-cols-[1fr_20rem]">
            <div>
                <p className="flex items-center gap-2 font-semibold text-danger">
                    <FlagIcon className="size-5" aria-hidden="true" />
                    {reason}
                </p>
                <h2 className="mt-2 text-2xl font-semibold text-primary">{member.name}</h2>
                <p className="mt-1 text-sm text-ink/75">
                    Reported by {reporter}, {sentAt}.{aboutMember > 1 && <strong className="text-ink"> {aboutMember} reports about this member in total.</strong>}
                </p>
                {details && <blockquote className="mt-4 rounded-control bg-surface p-4 whitespace-pre-wrap">{details}</blockquote>}
                {member.profileId && (
                    <div className="mt-5 flex flex-wrap gap-x-5 gap-y-2">
                        <Link href={route('admin.reviews.show', member.profileId)} className="link-underline text-primary">
                            Open the profile
                        </Link>
                        <Link href={route('admin.members.index', { search: member.email })} className="link-underline text-primary">
                            Suspend or remove
                        </Link>
                    </div>
                )}
            </div>
            {isOpen ? (
                <form onSubmit={close} className="grid content-start gap-3">
                    <label htmlFor={`note-${id}`} className="control-label mb-0">
                        What did you do? (only the team sees this)
                    </label>
                    <textarea id={`note-${id}`} rows={3} maxLength={1000} value={data.team_note} onChange={(event) => setData('team_note', event.target.value)} className="control-input" />
                    {errors.team_note && <p className="text-sm text-danger">{errors.team_note}</p>}
                    <button disabled={processing} className="lift btn-primary">
                        Close report
                    </button>
                </form>
            ) : (
                teamNote && (
                    <p className="self-start rounded-control bg-surface-alt p-4 text-sm">
                        <strong className="block">Team note</strong>
                        {teamNote}
                    </p>
                )
            )}
        </li>
    );
}

export default function Index({ show, totals, reports, status }) {
    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Reports</h1>
                    <p>Members tell you about somebody. The person reported does not hear who it was.</p>
                </>
            }
            art={<Art icon={ShieldCheckIcon} />}
        >
            <Head title="Reports" />

            <div className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}
                <nav aria-label="Filter reports" className="flex gap-2">
                    {[
                        ['open', 'Open', InboxIcon],
                        ['handled', 'Closed', CheckCircleIcon],
                    ].map(([key, label, Icon]) => (
                        <Link key={key} href={route('admin.reports.index', { show: key })} aria-current={key === show ? 'page' : undefined} className="pill-tab">
                            <Icon className="size-5" aria-hidden="true" />
                            {label}
                            <span className="count">{totals[key]}</span>
                        </Link>
                    ))}
                </nav>
                {reports.data.length === 0 && (
                    <EmptyState icon={ShieldCheckIcon} title={show === 'open' ? 'No open reports' : 'No closed reports yet'}>
                        {show === 'open' && 'Everything is calm, alhamdulillah.'}
                    </EmptyState>
                )}
                <ul className="grid gap-4 *:only:col-span-full xl:grid-cols-2">
                    {reports.data.map((report) => (
                        <Report key={report.id} report={report} isOpen={show === 'open'} />
                    ))}
                </ul>
                <Pagination paginator={reports} />
            </div>
        </AuthenticatedLayout>
    );
}
