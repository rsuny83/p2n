import Art from '@/Components/Art';
import ColorField from '@/Components/ColorField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/SelectInput';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    BuildingLibraryIcon,
    ChatBubbleBottomCenterTextIcon,
    CheckCircleIcon,
    ClipboardDocumentListIcon,
    GiftIcon,
    GlobeAltIcon,
    HeartIcon,
    PrinterIcon,
    UsersIcon,
} from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const shapes = {
    a5: 'aspect-[148/210]',
    a4: 'aspect-[210/297]',
    post: 'aspect-square',
    story: 'aspect-[9/16] max-w-xs',
};

const pointCount = 6;

function Wording({ settings, onSaved }) {
    const { data, setData, transform, put, processing, errors } = useForm({
        ...settings,
        for_parents: settings.for_parents ?? '',
        points: Array.from({ length: pointCount }, (_, index) => settings.points[index] ?? ''),
    });

    const save = (event) => {
        event.preventDefault();
        transform((answers) => ({ ...answers, points: answers.points.filter((point) => point.trim() !== '') }));
        put(route('admin.leaflets.update'), { preserveScroll: true, onSuccess: onSaved });
    };

    const field = (name) => ({ id: name, value: data[name], error: errors[name], onChange: (event) => setData(name, event.target.value) });
    const color = (name) => ({ id: name, value: data[name], error: errors[name], onChange: (value) => setData(name, value) });
    const pointError = errors.points ?? Object.entries(errors).find(([name]) => name.startsWith('points.'))?.[1];

    return (
        <Panel title="Wording and colours">
            <form onSubmit={save} className="grid gap-4 sm:grid-cols-6">
                <div className="sm:col-span-2">
                    <ColorField {...color('color_primary')} label="Main colour" />
                </div>
                <div className="sm:col-span-2">
                    <ColorField {...color('color_accent')} label="Accent" />
                </div>
                <div className="sm:col-span-2">
                    <ColorField {...color('color_surface')} label="Background" />
                </div>
                <Field {...field('intro')} label="Line under the tagline" icon={HeartIcon} maxLength={80} required className="sm:col-span-6" />
                <Field {...field('question')} label="Question" icon={ChatBubbleBottomCenterTextIcon} maxLength={90} required className="sm:col-span-6" />
                <fieldset className="grid gap-3 sm:col-span-6 sm:grid-cols-2">
                    <legend className="control-label">What people get</legend>
                    {data.points.map((point, index) => (
                        <div key={index} className="control">
                            <CheckCircleIcon className="control-icon" aria-hidden="true" />
                            <input
                                value={point}
                                maxLength="45"
                                aria-label={`Line ${index + 1}`}
                                placeholder={`Line ${index + 1}`}
                                onChange={(event) => setData('points', data.points.map((old, position) => (position === index ? event.target.value : old)))}
                                className="control-input"
                            />
                        </div>
                    ))}
                    <InputError message={pointError} className="sm:col-span-2" />
                </fieldset>
                <div className="sm:col-span-6">
                    <InputLabel htmlFor="for_parents" value="For parents" />
                    <div className="control">
                        <UsersIcon className="control-icon top-4 translate-y-0" aria-hidden="true" />
                        <textarea {...field('for_parents')} error={undefined} rows="3" maxLength="170" placeholder="Leave empty to leave it out" className="control-input" />
                    </div>
                    <InputError message={errors.for_parents} className="mt-2" />
                </div>
                <Field {...field('offer')} label="Above the mosque discount" icon={GiftIcon} maxLength={50} required className="sm:col-span-3" />
                <Field {...field('web_address')} label="Website address" icon={GlobeAltIcon} maxLength={60} required className="sm:col-span-3" />
                <div className="sm:col-span-6">
                    <PrimaryButton disabled={processing}>Save wording and colours</PrimaryButton>
                    <p className="mt-3 text-sm text-ink/70">The logo, tagline and fonts come from the brand settings, the discount from the membership settings.</p>
                </div>
            </form>
        </Panel>
    );
}

export default function Leaflets({ mosques, chosen, formats, settings, status }) {
    const [mosque, setMosque] = useState(chosen ? String(chosen) : '');
    const [format, setFormat] = useState(formats[0].name);
    const [version, setVersion] = useState(0);

    const current = formats.find(({ name }) => name === format);
    const page = { format, ...(mosque && { mosque }) };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Leaflets</h1>
                    <p>Print them for mosques, or share them on WhatsApp, Facebook and Instagram.</p>
                </>
            }
            art={<Art icon={PrinterIcon} couple />}
        >
            <Head title="Leaflets" />

            <div className="page-body">
                <div className="page-columns items-start">
                    <Panel title="Print and share">
                        <div className="grid gap-4">
                            <Field as={SelectInput} id="mosque" label="For" icon={BuildingLibraryIcon} value={mosque} onChange={setMosque}>
                                <option value="">Everybody (no discount)</option>
                                {mosques.map(({ id, name, city, is_active }) => (
                                    <option key={id} value={id}>
                                        {name}, {city}
                                        {is_active ? '' : ' (link is off)'}
                                    </option>
                                ))}
                            </Field>
                            <fieldset>
                                <legend className="control-label">Format</legend>
                                <div className="grid grid-cols-2 gap-2 xl:grid-cols-4">
                                    {formats.map(({ name, label, purpose }) => (
                                        <label key={name} className="chip flex-col items-start! gap-0 rounded-control! px-3! py-2! text-start">
                                            <input type="radio" name="format" value={name} checked={format === name} onChange={() => setFormat(name)} className="sr-only" />
                                            <strong className="block font-semibold">{label}</strong>
                                            <span className="block text-sm font-normal opacity-80">{purpose}</span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            <a href={route('admin.leaflets.show', page)} target="_blank" rel="noopener" className="lift btn-accent">
                                <PrinterIcon className="size-5" aria-hidden="true" />
                                {current.isForPrint ? 'Open to print or save' : 'Open to save the picture'}
                            </a>
                            <iframe
                                key={`${format}-${mosque}-${version}`}
                                src={route('admin.leaflets.show', { ...page, preview: 1 })}
                                title={`Preview: ${current.label}`}
                                className={`mx-auto w-full max-w-lg rounded-control border border-line shadow-box ${shapes[format]}`}
                            />
                        </div>
                    </Panel>
                    <div className="page-stack">
                        {settings && <Wording settings={settings} onSaved={() => setVersion((number) => number + 1)} />}
                        <Panel title="Joining on paper">
                            <p>For people who are not at ease with a computer. The form asks the same questions as the website. You type it in, and they get an email to choose their password.</p>
                            <div className="mt-4 flex flex-wrap gap-3">
                                <a href={route('admin.registration-form', mosque || undefined)} target="_blank" rel="noopener" className="btn-outline">
                                    <PrinterIcon className="size-5" aria-hidden="true" />
                                    Print the form
                                </a>
                                <Link href={route('admin.paper-registrations.create', mosque ? { mosque } : {})} className="btn-primary">
                                    <ClipboardDocumentListIcon className="size-5" aria-hidden="true" />
                                    Enter a filled-in form
                                </Link>
                            </div>
                        </Panel>
                    </div>
                </div>
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
