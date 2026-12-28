import Art from '@/Components/Art';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import SelectInput from '@/Components/SelectInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    BuildingLibraryIcon, BuildingStorefrontIcon, ChatBubbleBottomCenterTextIcon, ChatBubbleLeftRightIcon, CheckBadgeIcon,
    EyeSlashIcon, HashtagIcon, HeartIcon, IdentificationIcon, LanguageIcon, MapPinIcon, MegaphoneIcon, ShieldCheckIcon,
    SparklesIcon, SwatchIcon, TagIcon, UserIcon, UserPlusIcon, UsersIcon,
} from '@heroicons/react/24/outline';
import { Head, useForm } from '@inertiajs/react';

const statIconComponents = {
    identification: IdentificationIcon,
    sparkles: SparklesIcon,
    'eye-slash': EyeSlashIcon,
    'check-badge': CheckBadgeIcon,
    heart: HeartIcon,
    users: UsersIcon,
    user: UserIcon,
    'user-plus': UserPlusIcon,
    'shield-check': ShieldCheckIcon,
    'building-library': BuildingLibraryIcon,
    'chat-bubble-left-right': ChatBubbleLeftRightIcon,
    'map-pin': MapPinIcon,
};

const colors = {
    color_primary: 'Primary (buttons, headings)',
    color_accent: 'Accent (highlights, borders)',
    color_surface: 'Page background',
    color_panel: 'Cards and forms',
    color_ink: 'Text',
    color_danger: 'Errors and delete buttons',
};

const images = {
    logo: ['Logo', 'PNG, JPG or WebP, up to 1 MB', 'image/png,image/jpeg,image/webp'],
    favicon: ['Favicon', 'Square PNG, up to 256 KB', 'image/png'],
    hero_image: ['Home page photo', 'JPG, PNG or WebP, up to 2 MB', 'image/png,image/jpeg,image/webp'],
};

const contacts = {
    contact_email: ['Public email', 'email'],
    phone: ['Phone number', 'tel'],
    top_bar_text: ['Top bar text', 'text', MegaphoneIcon, { className: 'sm:col-span-2' }],
};

const social = {
    facebook_url: ['Facebook link', 'url'],
    instagram_url: ['Instagram link', 'url'],
    youtube_url: ['YouTube link', 'url'],
    tiktok_url: ['TikTok link', 'url'],
    x_url: ['X link', 'url'],
    whatsapp_url: ['WhatsApp link (https://wa.me/...)', 'url'],
};

export default function BrandSettings({
    settings,
    images: currentImages,
    customImages,
    bannerPhotos,
    maximumBannerPhotos,
    fonts,
    statIcons,
    status,
}) {
    const { data, setData, post, processing, errors } = useForm({
        ...settings,
        stats: [0, 1, 2, 3].map(
            (index) => settings.stats[index] ?? { icon: 'heart', value: '', label: '' },
        ),
        logo: null,
        favicon: null,
        hero_image: null,
        remove: [],
        new_banner_photos: [],
        removed_banner_photos: [],
    });

    const submit = (event) => {
        event.preventDefault();
        post(route('admin.brand-settings.update'), {
            forceFormData: true,
            preserveScroll: true,
            // The colours and fonts live in the page head, so load it again.
            onSuccess: () => window.location.reload(),
        });
    };

    const text = (name, label, type = 'text', icon, props = {}) => (
        <Field
            key={name}
            id={name}
            label={label}
            type={type}
            icon={icon}
            value={data[name] ?? ''}
            onChange={(event) => setData(name, event.target.value)}
            error={errors[name]}
            {...props}
        />
    );

    const setStat = (index, key, value) =>
        setData(
            'stats',
            data.stats.map((stat, position) =>
                position === index ? { ...stat, [key]: value } : stat,
            ),
        );

    const font = (name, label) => (
        <Field
            as={SelectInput}
            id={name}
            label={label}
            icon={LanguageIcon}
            value={data[name]}
            onChange={(value) => setData(name, value)}
            error={errors[name]}
        >
            {fonts.map((option) => (
                <option key={option} value={option}>
                    {option}
                </option>
            ))}
        </Field>
    );

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>
                        Brand settings
                    </h1>
                    <p className="mt-1">
                        Changes apply to the website and every dashboard.
                    </p>
                </>
            }
            art={<Art icon={SwatchIcon} />}
        >
            <Head title="Brand settings" />

            <form onSubmit={submit} className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}

                <div className="page-columns">
                    <div className="page-stack">
                        <Section title="Identity">
                            {text('site_name', 'Site name', 'text', BuildingStorefrontIcon, { required: true })}
                            {text('tagline', 'Tagline', 'text', ChatBubbleBottomCenterTextIcon, { required: true })}
                        </Section>
                        <Section title="Colours">
                            {Object.entries(colors).map(([name, label]) => (
                                <div key={name}>
                                    <InputLabel htmlFor={name} value={label} />
                                    <div className="control">
                                        <input
                                            type="color"
                                            aria-label={`Pick: ${label}`}
                                            value={data[name]}
                                            onChange={(event) => setData(name, event.target.value)}
                                            className="control-swatch"
                                        />
                                        <input
                                            id={name}
                                            value={data[name]}
                                            maxLength="7"
                                            spellCheck="false"
                                            onChange={(event) => setData(name, event.target.value)}
                                            className="control-input ps-16 font-mono"
                                        />
                                    </div>
                                    <InputError message={errors[name]} className="mt-2" />
                                </div>
                            ))}
                            <div
                                className="rounded-control border border-ink/10 p-6 sm:col-span-2"
                                style={{ background: data.color_surface, color: data.color_ink }}
                            >
                                <p className="text-sm">Preview</p>
                                <p className="mt-2 font-display text-3xl font-semibold" style={{ color: data.color_primary }}>
                                    {data.tagline}
                                </p>
                                <span
                                    className="mt-4 inline-block rounded-control border-2 px-6 py-2 font-semibold"
                                    style={{ background: data.color_primary, color: data.color_surface, borderColor: data.color_accent }}
                                >
                                    Create your profile
                                </span>
                            </div>
                        </Section>
                        <Section title="Typography">
                            {font('font_heading', 'Heading font')}
                            {font('font_body', 'Body font')}
                            <div className="sm:col-span-2">
                                <InputLabel htmlFor="font_size" value={`Base size: ${data.font_size}px`} />
                                <input
                                    id="font_size"
                                    type="range"
                                    min="14"
                                    max="20"
                                    value={data.font_size}
                                    onChange={(event) => setData('font_size', Number(event.target.value))}
                                    className="mt-3 w-full accent-primary"
                                />
                                <InputError message={errors.font_size} className="mt-2" />
                            </div>
                        </Section>
                        <Section title="Numbers bar">
                            <p className="sm:col-span-2">
                                Shown on the home page. Use true figures only. Clear all
                                of them to hide the bar.
                            </p>
                            {data.stats.map((stat, index) => (
                                <div key={index} className="grid grid-cols-[1fr_6.5rem] gap-3 rounded-control border border-ink/10 p-3 sm:col-span-2 xl:grid-cols-[1fr_6.5rem_1.4fr]">
                                    <Field
                                        as={SelectInput}
                                        id={`stat-${index}-icon`}
                                        label="Icon"
                                        icon={statIconComponents[stat.icon]}
                                        value={stat.icon}
                                        onChange={(value) => setStat(index, 'icon', value)}
                                        error={errors[`stats.${index}.icon`]}
                                    >
                                        {Object.entries(statIcons).map(([icon, name]) => (
                                            <option key={icon} value={icon}>
                                                {name}
                                            </option>
                                        ))}
                                    </Field>
                                    {[
                                        ['value', 'Number', 12, HashtagIcon],
                                        ['label', 'Label', 40, TagIcon],
                                    ].map(([key, label, maxLength, icon]) => (
                                        <Field
                                            key={key}
                                            id={`stat-${index}-${key}`}
                                            label={label}
                                            icon={icon}
                                            maxLength={maxLength}
                                            value={stat[key] ?? ''}
                                            onChange={(event) => setStat(index, key, event.target.value)}
                                            error={errors[`stats.${index}.${key}`]}
                                        />
                                    ))}
                                </div>
                            ))}
                        </Section>
                    </div>
                    <div className="page-stack">
                        <Section title="Images">
                            {Object.entries(images).map(([name, [label, hint, accept]]) => (
                                <div key={name} className="last:sm:col-span-2">
                                    <InputLabel htmlFor={name} value={label} />
                                    {currentImages[name] && (
                                        <img src={currentImages[name]} alt="" className="mt-2 h-20 w-auto rounded-control border border-ink/10 bg-surface p-2" />
                                    )}
                                    <input
                                        id={name}
                                        type="file"
                                        accept={accept}
                                        onChange={(event) => setData(name, event.target.files[0] ?? null)}
                                        className="control-file"
                                    />
                                    <p className="mt-1 text-sm text-ink/70">{hint}</p>
                                    {customImages.includes(name) && (
                                        <label className="mt-2 flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={data.remove.includes(name)}
                                                onChange={(event) =>
                                                    setData(
                                                        'remove',
                                                        event.target.checked
                                                            ? [...data.remove, name]
                                                            : data.remove.filter((item) => item !== name),
                                                    )
                                                }
                                                className="size-5 rounded-control border-ink/25 text-primary focus:ring-primary"
                                            />
                                            Go back to the default
                                        </label>
                                    )}
                                    <InputError message={errors[name]} className="mt-2" />
                                </div>
                            ))}
                        </Section>
                        <Section title="Home page banner">
                            <label className="flex items-center justify-between gap-6 sm:col-span-2">
                                <span>
                                    <span className="block font-semibold">Show photos behind the banner</span>
                                    <span className="text-sm text-ink/70">They fade into each other every few seconds.</span>
                                </span>
                                <input
                                    type="checkbox"
                                    role="switch"
                                    checked={data.show_banner_photos}
                                    onChange={(event) => setData('show_banner_photos', event.target.checked)}
                                    className="toggle"
                                />
                            </label>
                            {bannerPhotos.length > 0 && (
                                <ul className="grid grid-cols-2 gap-4 sm:col-span-2 sm:grid-cols-3">
                                    {bannerPhotos.map(({ name, url }, index) => (
                                        <li key={name}>
                                            <img src={url} alt="" className="aspect-[8/5] w-full rounded-control object-cover" />
                                            <label className="mt-2 flex items-center gap-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    checked={data.removed_banner_photos.includes(name)}
                                                    onChange={(event) =>
                                                        setData(
                                                            'removed_banner_photos',
                                                            event.target.checked
                                                                ? [...data.removed_banner_photos, name]
                                                                : data.removed_banner_photos.filter((item) => item !== name),
                                                        )
                                                    }
                                                    className="size-5 rounded-control border-ink/25 text-primary focus:ring-primary"
                                                />
                                                Remove photo {index + 1}
                                            </label>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <div className="sm:col-span-2">
                                <InputLabel htmlFor="new_banner_photos" value="Add photos" />
                                <input
                                    id="new_banner_photos"
                                    type="file"
                                    multiple
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(event) => setData('new_banner_photos', [...event.target.files])}
                                    className="control-file"
                                />
                                <p className="mt-1 text-sm text-ink/70">
                                    Wide photos, up to 2 MB each. Add up to 3 at a time, {maximumBannerPhotos} in total. Without your own photos, the ones that come with the site are shown.
                                </p>
                                {Object.entries(errors)
                                    .filter(([name]) => name.startsWith('new_banner_photos'))
                                    .map(([name, message]) => (
                                        <InputError key={name} message={message} className="mt-2" />
                                    ))}
                            </div>
                        </Section>
                        <Section title="Top bar, footer and contact">
                            <p className="sm:col-span-2">
                                Anything left empty is not shown on the website.
                            </p>
                            {Object.entries(contacts).map(([name, [label, type, icon, props]]) => text(name, label, type, icon, props))}
                            {text('address', 'Address', 'text', MapPinIcon, { multiline: true, rows: 3, maxLength: 200 })}
                            {text('footer_text', 'Short footer text', 'text', ChatBubbleBottomCenterTextIcon, { multiline: true, rows: 3, maxLength: 200 })}
                        </Section>
                        <Section title="Social media">
                            {Object.entries(social).map(([name, [label, type]]) => text(name, label, type))}
                        </Section>
                    </div>
                </div>

                <div>
                    <PrimaryButton disabled={processing}>Save changes</PrimaryButton>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
