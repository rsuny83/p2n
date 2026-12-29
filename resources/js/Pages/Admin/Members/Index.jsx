import Art from '@/Components/Art';
import DangerButton from '@/Components/DangerButton';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import Pagination from '@/Components/Pagination';
import ProfileArch from '@/Components/ProfileArch';
import SecondaryButton from '@/Components/SecondaryButton';
import SelectInput from '@/Components/SelectInput';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ArrowPathIcon, ChatBubbleBottomCenterTextIcon, FlagIcon, NoSymbolIcon, TrashIcon, UserIcon, UsersIcon } from '@heroicons/react/24/outline';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const filters = { all: 'Everyone', approved: 'Approved', pending: 'In review', rejected: 'Needs a change', draft: 'Unfinished', suspended: 'Suspended' };

const day = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });

const action = 'inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 text-sm font-semibold transition hover:bg-surface-alt';

/** Suspend or remove, always with a reason, which the member gets by email. */
function DecisionForm({ member, isRemoving, reasons, onDone }) {
    const { data, setData, patch, delete: destroy, processing, errors } = useForm({ is_suspended: true, reason: '', note: '' });

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        return isRemoving ? destroy(route('admin.members.destroy', member.id), options) : patch(route('admin.members.update', member.id), options);
    };

    return (
        <form onSubmit={submit} className="mt-3 grid gap-5">
            <p>
                {isRemoving
                    ? 'The profile, photos, messages and account are deleted for good. This cannot be undone.'
                    : `${member.name} is logged out and cannot log in. Other members no longer see the profile or the conversations. You can open the account again at any time.`}
                {member.isPaying && (isRemoving ? ' The paid membership ends today, without a refund.' : ' The paid membership is not renewed.')}
            </p>
            <Field as={SelectInput} id="reason" label="Reason" icon={FlagIcon} value={data.reason} onChange={(reason) => setData('reason', reason)} error={errors.reason} required>
                <option value="">Please choose</option>
                {Object.entries(reasons).map(([key, label]) => (
                    <option key={key} value={key}>
                        {label}
                    </option>
                ))}
            </Field>
            <Field
                id="note"
                label="Note to the member (optional)"
                hint="The member gets the reason and this note by email."
                icon={ChatBubbleBottomCenterTextIcon}
                multiline
                rows={3}
                maxLength={500}
                value={data.note}
                onChange={(event) => setData('note', event.target.value)}
                error={errors.note ?? errors.payment}
            />
            <div className="flex flex-wrap gap-3">
                <DangerButton disabled={processing}>{isRemoving ? 'Remove for good' : 'Suspend'}</DangerButton>
                <SecondaryButton onClick={onDone}>Cancel</SecondaryButton>
            </div>
        </form>
    );
}

function MemberCard({ member, onSuspend, onRemove }) {
    const { id, name, email, emailVerified, gender, age, city, status, joinedAt, mosque, isPaying, suspensionReason, photoUrl, isTeam } = member;
    const isSuspended = status === 'suspended';

    return (
        <li className="panel flex flex-col gap-3">
            <div className="flex gap-4">
                <ProfileArch gender={gender} photoUrl={photoUrl} className={`h-24 w-19 shrink-0 ${isSuspended ? 'opacity-40' : ''}`} />
                <div className="min-w-0 grow text-sm">
                    <h2 className="truncate text-lg leading-snug font-semibold text-primary">{name}</h2>
                    <p className="truncate" title={email}>
                        {email}
                    </p>
                    <p>
                        {age} years, {city}
                    </p>
                    <p className="text-ink/70">
                        Joined {day.format(new Date(joinedAt))}
                        {mosque && ` through ${mosque}`}
                    </p>
                </div>
            </div>
            <p className="flex flex-wrap gap-2 text-sm">
                <span className={`tag ${isSuspended ? 'tag-danger' : ''}`}>{filters[status]}</span>
                {isPaying && <span className="tag">Full member</span>}
                {!emailVerified && <span className="tag">Email not confirmed</span>}
                {isTeam && <span className="tag">Team</span>}
            </p>
            {isSuspended && <p className="text-sm">Reason: {suspensionReason}</p>}
            <div className="-mx-3 mt-auto -mb-2 flex flex-wrap border-t border-line pt-2">
                {status !== 'draft' && (
                    <Link href={route('admin.reviews.show', id)} className={`${action} text-primary`}>
                        <UserIcon className="size-4.5" aria-hidden="true" />
                        Profile
                    </Link>
                )}
                {!isTeam &&
                    (isSuspended ? (
                        <button type="button" onClick={() => router.patch(route('admin.members.update', id), { is_suspended: false }, { preserveScroll: true })} className={`${action} text-primary`}>
                            <ArrowPathIcon className="size-4.5" aria-hidden="true" />
                            Open again
                        </button>
                    ) : (
                        <button type="button" onClick={onSuspend} className={`${action} text-primary`}>
                            <NoSymbolIcon className="size-4.5" aria-hidden="true" />
                            Suspend
                        </button>
                    ))}
                {!isTeam && (
                    <button type="button" onClick={onRemove} aria-label={`Remove ${name}`} title="Remove" className={`${action} ms-auto text-danger`}>
                        <TrashIcon className="size-4.5" aria-hidden="true" />
                    </button>
                )}
            </div>
        </li>
    );
}

export default function Index({ search, show, counts, reasons, members, status }) {
    const [decision, setDecision] = useState(null);
    const isRemoving = decision?.isRemoving;
    const close = () => setDecision(null);

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Members</h1>
                    <p>Everybody who registered. Search by name, email or town in the bar above.</p>
                </>
            }
            art={<Art icon={UsersIcon} />}
        >
            <Head title="Members" />

            <div className="page-body">
                <nav aria-label="Filter members" className="flex flex-wrap gap-2">
                    {Object.entries(filters).map(([key, label]) => (
                        <Link
                            key={key}
                            href={route('admin.members.index', { ...(key !== 'all' && { show: key }), ...(search && { search }) })}
                            aria-current={key === show ? 'page' : undefined}
                            className="pill-tab"
                        >
                            {label}
                            <span className="count">{counts[key]}</span>
                        </Link>
                    ))}
                </nav>
                {search && (
                    <p role="status">
                        Results for “{search}”.
                        <Link href={route('admin.members.index')} className="link-underline ms-2 text-primary">
                            Show everyone
                        </Link>
                    </p>
                )}
                {members.data.length === 0 && (
                    <EmptyState icon={UsersIcon} title="Nobody here">
                        {search ? 'No member in this list matches your search.' : 'No member is in this list at the moment.'}
                    </EmptyState>
                )}
                <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {members.data.map((member) => (
                        <MemberCard key={member.id} member={member} onSuspend={() => setDecision({ member })} onRemove={() => setDecision({ member, isRemoving: true })} />
                    ))}
                </ul>
                <Pagination paginator={members} />
            </div>

            <Sheet open={decision !== null} onClose={close} icon={isRemoving ? TrashIcon : NoSymbolIcon} title={`${isRemoving ? 'Remove' : 'Suspend'} ${decision?.member.name ?? 'member'}?`}>
                {decision && <DecisionForm {...decision} reasons={reasons} onDone={close} />}
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
