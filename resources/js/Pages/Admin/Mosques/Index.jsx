import Art from '@/Components/Art';
import DangerButton from '@/Components/DangerButton';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    ArrowDownTrayIcon,
    BuildingLibraryIcon,
    CheckIcon,
    EnvelopeIcon,
    LinkIcon,
    MapPinIcon,
    PencilSquareIcon,
    PlusIcon,
    PrinterIcon,
    TrashIcon,
    UserIcon,
} from '@heroicons/react/24/outline';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function MosqueForm({ mosque, onDone }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: mosque?.name ?? '',
        city: mosque?.city ?? '',
        contact_name: mosque?.contact_name ?? '',
        contact_email: mosque?.contact_email ?? '',
        is_active: mosque?.is_active ?? true,
    });

    const save = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        return mosque ? put(route('admin.mosques.update', mosque.id), options) : post(route('admin.mosques.store'), options);
    };

    const field = (name) => ({
        id: name,
        value: data[name],
        error: errors[name],
        onChange: (event) => setData(name, event.target.value),
    });

    return (
        <form onSubmit={save} className="mt-5 grid gap-5 sm:grid-cols-2">
            <Field {...field('name')} label="Name of the mosque" placeholder="Masjid An-Noor" icon={BuildingLibraryIcon} maxLength={120} required className="sm:col-span-2" />
            <Field {...field('city')} label="Town or city" placeholder="Blackburn" icon={MapPinIcon} maxLength={80} required />
            <Field {...field('contact_name')} label="Contact person" placeholder="Optional" icon={UserIcon} maxLength={120} />
            <Field {...field('contact_email')} type="email" label="Contact email" placeholder="Optional" icon={EnvelopeIcon} hint="Only your team sees the contact." className="sm:col-span-2" />
            <div className="flex flex-wrap gap-3 sm:col-span-2">
                <PrimaryButton disabled={processing}>{mosque ? 'Save' : 'Add mosque'}</PrimaryButton>
                <SecondaryButton onClick={onDone}>Cancel</SecondaryButton>
            </div>
        </form>
    );
}

function CopyLink({ url }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(url);
        setCopied(true);
        setTimeout(() => setCopied(false), 2500);
    };

    return (
        <div className="flex items-center gap-2 rounded-control bg-surface-alt ps-3">
            {/* A field, so that the link can also be selected by hand. */}
            <input readOnly value={url} aria-label="Link of this mosque" onFocus={(event) => event.target.select()} className="min-w-0 grow border-0 bg-transparent p-0 text-sm focus:ring-0" />
            <button type="button" onClick={copy} className="flex min-h-11 shrink-0 items-center gap-1.5 rounded-control px-3 text-sm font-semibold text-primary transition hover:bg-primary hover:text-surface">
                {copied ? <CheckIcon className="size-4.5" aria-hidden="true" /> : <LinkIcon className="size-4.5" aria-hidden="true" />}
                <span aria-live="polite">{copied ? 'Copied' : 'Copy link'}</span>
            </button>
        </div>
    );
}

const action = 'inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 text-sm font-semibold transition hover:bg-surface-alt';

function MosqueCard({ mosque, onEdit, onDelete }) {
    const { id, name, city, contact_name, contact_email, is_active, joinUrl, joined, approved, paid } = mosque;

    const switchLink = () =>
        router.put(route('admin.mosques.update', id), { name, city, contact_name, contact_email, is_active: !is_active }, { preserveScroll: true });

    return (
        <li className="panel flex flex-col gap-4">
            <div className="flex gap-4">
                <img
                    src={route('admin.mosques.qr-code', [id, 'svg'])}
                    alt={`QR code of ${name}`}
                    width="112"
                    height="112"
                    loading="lazy"
                    className={`size-28 shrink-0 rounded-control border border-line transition ${is_active ? '' : 'opacity-30'}`}
                />
                <div className="min-w-0 grow">
                    <h2 className="text-xl leading-snug font-semibold break-words text-primary">{name}</h2>
                    <p className="text-sm">{city}</p>
                    <dl className="mt-2 flex gap-5">
                        {[
                            ['Joined', joined],
                            ['Approved', approved],
                            ['Paid', paid],
                        ].map(([label, count]) => (
                            <div key={label} className="flex flex-col-reverse">
                                <dt className="text-sm text-ink/70">{label}</dt>
                                <dd className="font-display text-2xl leading-tight font-semibold text-primary">{count}</dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </div>
            {(contact_name || contact_email) && (
                <p className="text-sm break-words">
                    Contact: {contact_name} {contact_email && <a href={`mailto:${contact_email}`} className="link-underline text-primary">{contact_email}</a>}
                </p>
            )}
            <div className="mt-auto grid gap-3">
                <CopyLink url={joinUrl} />
                <Toggle id={`active-${id}`} label="Link is on" hint={is_active ? undefined : 'New members are not counted for this mosque.'} checked={is_active} onChange={switchLink} />
                <div className="-mx-3 -mb-2 flex flex-wrap border-t border-line pt-2">
                    <a href={route('admin.mosques.poster', id)} target="_blank" rel="noopener" className={`${action} text-primary`}>
                        <PrinterIcon className="size-4.5" aria-hidden="true" />
                        Poster
                    </a>
                    <a href={route('admin.mosques.qr-code', [id, 'png'])} download className={`${action} text-primary`}>
                        <ArrowDownTrayIcon className="size-4.5" aria-hidden="true" />
                        QR code
                    </a>
                    <button type="button" onClick={onEdit} className={`${action} text-primary`}>
                        <PencilSquareIcon className="size-4.5" aria-hidden="true" />
                        Edit
                    </button>
                    <button type="button" onClick={onDelete} aria-label={`Delete ${name}`} title="Delete" className={`${action} ms-auto text-danger`}>
                        <TrashIcon className="size-4.5" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </li>
    );
}

export default function Index({ mosques, totals, discount, status }) {
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const remove = () => router.delete(route('admin.mosques.destroy', deleting.id), { preserveScroll: true, onSuccess: () => setDeleting(null) });

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Mosque partners</h1>
                    <p>
                        Each mosque has its own link, QR code and poster. {totals.active} switched on, {totals.joined}{' '}
                        {totals.joined === 1 ? 'member' : 'members'} joined this way.{discount > 0 && ` They get ${discount}% off their first payment.`}
                    </p>
                </>
            }
            art={<Art icon={BuildingLibraryIcon} />}
        >
            <Head title="Mosque partners" />

            <div className="page-body">
                <button type="button" onClick={() => setEditing({})} className="lift btn-accent justify-self-start">
                    <PlusIcon className="size-5" aria-hidden="true" />
                    Add a mosque
                </button>
                {mosques.data.length === 0 && (
                    <EmptyState icon={BuildingLibraryIcon} title="No mosques yet">
                        Add the first one. It gets its own link, a QR code and a poster to print.
                    </EmptyState>
                )}
                <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {mosques.data.map((mosque) => (
                        <MosqueCard key={mosque.id} mosque={mosque} onEdit={() => setEditing(mosque)} onDelete={() => setDeleting(mosque)} />
                    ))}
                </ul>
                <Pagination paginator={mosques} />
            </div>

            <Sheet open={editing !== null} onClose={() => setEditing(null)} icon={BuildingLibraryIcon} title={editing?.id ? 'Edit mosque' : 'Add a mosque'}>
                <MosqueForm mosque={editing?.id ? editing : null} onDone={() => setEditing(null)} />
            </Sheet>
            <Sheet open={deleting !== null} onClose={() => setDeleting(null)} icon={TrashIcon} title={`Delete ${deleting?.name ?? 'mosque'}?`}>
                <p className="mt-3">
                    Its members stay, but you can no longer see that they came from this mosque. If you only want to stop the invitation, switch the link off instead.
                </p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <DangerButton onClick={remove}>Delete</DangerButton>
                    <SecondaryButton onClick={() => setDeleting(null)}>Keep it</SecondaryButton>
                </div>
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
