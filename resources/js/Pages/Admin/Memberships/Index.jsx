import Art from '@/Components/Art';
import DangerButton from '@/Components/DangerButton';
import Field from '@/Components/Field';
import Pagination from '@/Components/Pagination';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { CalendarDaysIcon, CreditCardIcon, PencilSquareIcon, PlusIcon, ReceiptPercentIcon, TicketIcon, TrashIcon, UsersIcon } from '@heroicons/react/24/outline';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const day = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
const states = {
    active: { label: 'Active', dates: 'renews' },
    ending: { label: 'Cancelled', dates: 'open until' },
    ended: { label: 'Ended', dates: 'ended' },
    failed: { label: 'Payment failed', dates: 'was due' },
};

function CodeForm({ code, onDone }) {
    const { data, setData, post, put, processing, errors } = useForm({
        code: code?.code ?? '',
        percent: code?.percent ?? 10,
        last_day: code?.last_day ?? '',
        maximum_uses: code?.maximum_uses ?? '',
        is_active: code?.is_active ?? true,
    });

    const save = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        return code ? put(route('admin.discount-codes.update', code.id), options) : post(route('admin.discount-codes.store'), options);
    };

    const field = (name, label, props) => (
        <Field id={name} label={label} value={data[name]} error={errors[name]} onChange={(event) => setData(name, event.target.value)} {...props} />
    );

    return (
        <form onSubmit={save} className="mt-5 grid gap-5 sm:grid-cols-2">
            {field('code', 'Code', { icon: TicketIcon, placeholder: 'RAMADAN25', maxLength: 30, autoCapitalize: 'characters', autoComplete: 'off', required: true })}
            {field('percent', 'Percent off', { icon: ReceiptPercentIcon, type: 'number', min: '1', max: '90', required: true })}
            {field('last_day', 'Last day (optional)', { icon: CalendarDaysIcon, type: 'date' })}
            {field('maximum_uses', 'How often (optional)', { icon: UsersIcon, type: 'number', min: '1', placeholder: 'No limit' })}
            <p className="text-sm text-ink/70 sm:col-span-2">It lowers the first payment only. If a member also has the mosque discount, the higher one counts.</p>
            <div className="sm:col-span-2">
                <Toggle id="is_active" label="Code works" checked={data.is_active} onChange={(checked) => setData('is_active', checked)} />
            </div>
            <div className="flex flex-wrap gap-3 sm:col-span-2">
                <PrimaryButton disabled={processing}>{code ? 'Save' : 'Create code'}</PrimaryButton>
                <SecondaryButton onClick={onDone}>Cancel</SecondaryButton>
            </div>
        </form>
    );
}

export default function Index({ isOpen, isTest, figures, codes, memberships, status }) {
    const { can } = usePage().props.auth;
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Memberships</h1>
                    <p>Who pays, what happens next, and your discount codes.</p>
                </>
            }
            art={<Art icon={CreditCardIcon} />}
        >
            <Head title="Memberships" />

            <div className="page-body">
                {(!isOpen || isTest) && (
                    <p className="notice">
                        {isOpen ? 'Test mode: these payments are only pretend.' : 'Payments are closed, so every member can use everything for free.'}{' '}
                        {can.manageSettings && (
                            <Link href={route('admin.membership-settings.edit')} className="link-underline text-primary">
                                Membership settings
                            </Link>
                        )}
                    </p>
                )}

                <dl className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                    {[
                        ['Full members', figures.active],
                        ...figures.plans.map(({ label, count }) => [label, count]),
                        ['Cancelled, still open', figures.ending],
                        ['Payment failed', figures.failed],
                    ].map(([label, count]) => (
                        <div key={label} className="panel flex flex-col-reverse justify-end">
                            <dt className="text-sm">{label}</dt>
                            <dd className="font-display text-3xl font-semibold text-primary">{count}</dd>
                        </div>
                    ))}
                </dl>

                <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                    <Panel title="Latest memberships">
                        {memberships.data.length === 0 && <p>Nobody has paid yet. New memberships appear here by themselves.</p>}
                        <ul>
                            {memberships.data.map(({ id, name, plan, price, through, since, date, state }) => (
                                <li key={id} className="flex flex-wrap items-center justify-between gap-x-5 gap-y-1 border-t border-line py-3 first:border-0 first:pt-0">
                                    <span className="min-w-0">
                                        <strong className="block break-words text-primary">{name}</strong>
                                        <span className="text-sm">
                                            {plan} {price}, since {day.format(new Date(since))}
                                            {through && `, through ${through}`}
                                        </span>
                                    </span>
                                    <span className="text-sm">
                                        <strong className={state === 'failed' ? 'text-danger' : ''}>{states[state].label}</strong>
                                        {date && `, ${states[state].dates} ${day.format(new Date(date))}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <Pagination paginator={memberships} />
                    </Panel>

                    <Panel
                        title="Discount codes"
                        action={
                            <button type="button" onClick={() => setEditing({})} className="lift btn-accent">
                                <PlusIcon className="size-5" aria-hidden="true" />
                                New code
                            </button>
                        }
                    >
                        {codes.length === 0 && <p>No codes yet. Create one for Ramadan, an event or a newsletter.</p>}
                        <ul>
                            {codes.map((code) => (
                                <li key={code.id} className="flex items-center gap-2 border-t border-line py-3 first:border-0 first:pt-0">
                                    <span className={`min-w-0 grow ${code.problem ? 'opacity-60' : ''}`}>
                                        <strong className="block break-words text-primary">
                                            {code.code}, {code.percent}% off
                                        </strong>
                                        <span className="text-sm">
                                            Used {code.uses}
                                            {code.maximum_uses && ` of ${code.maximum_uses}`} {code.uses === 1 && !code.maximum_uses ? 'time' : 'times'}
                                            {code.problem ? `. ${code.problem}` : code.last_day && `. Until ${day.format(new Date(code.last_day))}`}
                                        </span>
                                    </span>
                                    <button type="button" onClick={() => setEditing(code)} aria-label={`Edit ${code.code}`} title="Edit" className="bar-button shrink-0">
                                        <PencilSquareIcon className="size-5" aria-hidden="true" />
                                    </button>
                                    <button type="button" onClick={() => setDeleting(code)} aria-label={`Delete ${code.code}`} title="Delete" className="bar-button shrink-0 text-danger">
                                        <TrashIcon className="size-5" aria-hidden="true" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>
            </div>

            <Sheet open={editing !== null} onClose={() => setEditing(null)} icon={TicketIcon} title={editing?.id ? 'Edit code' : 'New discount code'}>
                <CodeForm code={editing?.id ? editing : null} onDone={() => setEditing(null)} />
            </Sheet>
            <Sheet open={deleting !== null} onClose={() => setDeleting(null)} icon={TrashIcon} title={`Delete ${deleting?.code ?? 'code'}?`}>
                <p className="mt-3">Nobody can use it any more, and you no longer see how often it was used. Memberships that used it stay as they are.</p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <DangerButton onClick={() => router.delete(route('admin.discount-codes.destroy', deleting.id), { preserveScroll: true, onSuccess: () => setDeleting(null) })}>Delete</DangerButton>
                    <SecondaryButton onClick={() => setDeleting(null)}>Keep it</SecondaryButton>
                </div>
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
