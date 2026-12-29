import Art from '@/Components/Art';
import ChoiceField from '@/Components/ChoiceField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import Toggle from '@/Components/Toggle';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useShowFirstError } from '@/useShowFirstError';
import { BuildingLibraryIcon, CreditCardIcon, CurrencyPoundIcon, SparklesIcon } from '@heroicons/react/24/outline';
import { Head, router, useForm, usePage } from '@inertiajs/react';

const noKeys = { test_secret: '', test_webhook_secret: '', live_secret: '', live_webhook_secret: '' };

/** Also finds the error of a single line, such as "free_features.2". */
const firstError = (errors, name) => errors[name] ?? Object.entries(errors).find(([key]) => key.startsWith(`${name}.`))?.[1];

function Lines({ id, label, hint = 'One on each line.', value, onChange, error, ...props }) {
    return (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <div className="control">
                <textarea
                    {...props}
                    id={id}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={`${id}-hint`}
                    className="control-input"
                />
            </div>
            <p id={`${id}-hint`} className="mt-2 text-sm text-ink/70">
                {hint}
            </p>
            <InputError message={error} className="mt-2" />
        </div>
    );
}

/** Everything about one package. How long it lasts is fixed, because the payments depend on it. */
function PackageForm({ plan, period, data, errors, onPrice, onChange, onHighlight }) {
    const { name, tagline, badge, features, is_shown: isShown } = data.plans[plan];
    const text = (key, label, value, props) => (
        <Field id={`${plan}_${key}`} label={label} value={value} onChange={(event) => onChange({ [key]: event.target.value })} error={errors[`plans.${plan}.${key}`]} {...props} />
    );

    return (
        <fieldset className={`grid content-start gap-4 rounded-card border p-4 sm:p-5 ${data.highlighted_plan === plan ? 'border-accent ring-1 ring-accent' : 'border-line'}`}>
            <legend className="rounded-full bg-surface-alt px-3 py-1 text-sm font-semibold text-primary">Paid every {period}</legend>
            {text('name', 'Name', name, { maxLength: 30, required: true })}
            <Field
                id={`${plan}_price`}
                label="Price in pounds"
                value={data[`${plan}_price`]}
                onChange={(event) => onPrice(event.target.value)}
                error={errors[`${plan}_price`]}
                type="number"
                step="0.01"
                min="1"
                max="1000"
                inputMode="decimal"
                icon={CurrencyPoundIcon}
                required
            />
            {text('tagline', 'Short line', tagline ?? '', { maxLength: 90 })}
            {text('badge', 'Badge', badge ?? '', { maxLength: 24, placeholder: 'For example: Best value' })}
            <Lines id={`${plan}_features`} label="Features" rows={7} value={features} onChange={(value) => onChange({ features: value })} error={firstError(errors, `plans.${plan}.features`)} />
            <Toggle id={`${plan}_shown`} label="Show this package" checked={isShown} onChange={(checked) => onChange({ is_shown: checked })} />
            <Toggle id={`${plan}_highlighted`} label="Make it stand out" checked={data.highlighted_plan === plan} onChange={onHighlight} />
        </fieldset>
    );
}

export default function MembershipSettings({ settings, periods, saved, webhookUrl, status }) {
    const { data, setData, put, processing, errors, isDirty } = useForm({ ...settings, ...noKeys });
    useShowFirstError(errors);
    const pageErrors = usePage().props.errors;

    // The answer of a test payment does not belong to the form.
    useShowFirstError(pageErrors);
    const isTest = data.stripe_mode === 'test';

    const save = (event) => {
        event.preventDefault();
        put(route('admin.membership-settings.update'), {
            preserveScroll: true,
            onSuccess: () => setData((current) => ({ ...current, ...noKeys })),
        });
    };

    const field = (name, label, props = {}) => (
        <Field id={name} label={label} value={data[name]} onChange={(event) => setData(name, event.target.value)} error={errors[name]} {...props} />
    );
    const key = (name, label, placeholder) =>
        field(name, label, {
            type: 'password',
            autoComplete: 'off',
            placeholder,
            hint: saved[name] ? 'Saved. Leave this empty to keep it.' : 'It is stored encrypted and never shown again.',
        });

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Membership settings</h1>
                    <p>Packages, prices, discounts and your Stripe account.</p>
                </>
            }
            art={<Art icon={CreditCardIcon} />}
        >
            <Head title="Membership settings" />

            <form onSubmit={save} className="page-body">
                <Panel title="Packages">
                    <p className="max-w-3xl leading-relaxed text-ink/75">
                        This is what visitors and members see on the membership page. New prices are for new memberships: current members keep the price they agreed to. The features are words
                        for the page only, because every package opens the same things.{' '}
                        <a href={route('pricing')} target="_blank" rel="noreferrer" className="font-semibold text-primary underline underline-offset-4">
                            See the page
                        </a>
                    </p>
                    <InputError message={errors.plans} className="mt-3" />
                    <div className="mt-5 grid gap-4 xl:grid-cols-3">
                        {Object.entries(periods).map(([plan, period]) => (
                            <PackageForm
                                key={plan}
                                plan={plan}
                                period={period}
                                data={data}
                                errors={errors}
                                onPrice={(value) => setData(`${plan}_price`, value)}
                                onChange={(change) => setData('plans', { ...data.plans, [plan]: { ...data.plans[plan], ...change } })}
                                onHighlight={(isOn) => setData('highlighted_plan', isOn ? plan : 'none')}
                            />
                        ))}
                    </div>
                </Panel>
                <Section title="Words on the membership page">
                    {field('page_title', 'Heading', { maxLength: 70, required: true })}
                    {field('page_intro', 'Line below the heading', { maxLength: 160 })}
                    <Lines id="free_features" label="Free for everyone" rows={6} value={data.free_features} onChange={(value) => setData('free_features', value)} error={firstError(errors, 'free_features')} />
                    <Lines id="full_features" label="With a membership" rows={6} value={data.full_features} onChange={(value) => setData('full_features', value)} error={firstError(errors, 'full_features')} />
                    <Lines id="page_note" label="Note below the packages" hint="About renewing, cancelling and refunds." rows={4} maxLength={600} value={data.page_note} onChange={(value) => setData('page_note', value)} error={errors.page_note} />
                    {field('guest_button', 'Button for visitors without an account', { maxLength: 30, required: true })}
                </Section>
                <div className="page-columns">
                    <div className="page-stack">
                        <Section title="Payments">
                            <div className="sm:col-span-2">
                                <Toggle
                                    id="is_required"
                                    label="Membership is on"
                                    hint="On: members pay for the full features. Off: everything is free and nobody can pay. People who already pay keep paying until they cancel."
                                    checked={data.is_required}
                                    onChange={(checked) => setData('is_required', checked)}
                                />
                            </div>
                        </Section>
                        <Section title="Discount and free features">
                            {field('mosque_discount', 'Mosque discount in percent', {
                                type: 'number',
                                min: '0',
                                max: '90',
                                icon: BuildingLibraryIcon,
                                hint: 'Off the first payment of members who joined with a mosque link or QR code. 0 means none.',
                            })}
                            {field('free_matches', 'Free matches on the dashboard', {
                                type: 'number',
                                min: '0',
                                max: '6',
                                icon: SparklesIcon,
                                hint: 'What your team suggests is always free to see.',
                            })}
                        </Section>
                        <Panel title="Try a test payment">
                            <p className="leading-relaxed">
                                This opens Stripe's payment page with your test key, for the monthly plan with the mosque discount. It works while payments are closed, and members notice nothing.
                            </p>
                            <p className="mt-3 leading-relaxed">
                                Pay with card number <span className="font-semibold whitespace-nowrap select-all">4242 4242 4242 4242</span>, any future date and any three digits.
                            </p>
                            <InputError message={pageErrors.test_payment} className="mt-3" />
                            <button type="button" className="btn-outline mt-4" disabled={!saved.test_secret || isDirty || processing} onClick={() => router.post(route('admin.test-payment.store'), {}, { preserveScroll: true })}>
                                Try a test payment
                            </button>
                            {(!saved.test_secret || isDirty) && (
                                <p className="mt-2 text-sm text-ink/70">{isDirty ? 'Save your changes first.' : 'Add and save your test secret key first.'}</p>
                            )}
                        </Panel>
                    </div>
                    <div className="page-stack">
                        <Section title="Stripe account">
                            <div className="sm:col-span-2">
                                <ChoiceField
                                    name="stripe_mode"
                                    label="Which keys the site uses"
                                    options={{ test: 'Test', live: 'Live' }}
                                    optionHints={{ test: 'Pretend payments, no money moves', live: 'Real payments' }}
                                    value={data.stripe_mode}
                                    onChange={(mode) => setData('stripe_mode', mode)}
                                    error={errors.stripe_mode}
                                />
                                {isTest && data.is_required && (
                                    <p className="notice mt-4">In test mode anybody can become a full member with a pretend card. Choose Live before you open the site to the public.</p>
                                )}
                            </div>
                            {key('test_secret', 'Test secret key', 'sk_test_…')}
                            {key('test_webhook_secret', 'Test signing secret (optional)', 'whsec_…')}
                            {key('live_secret', 'Live secret key', 'sk_live_…')}
                            {key('live_webhook_secret', 'Live signing secret', 'whsec_…')}
                        </Section>
                        <Panel title="How to connect Stripe">
                            <ol className="grid list-decimal gap-3 ps-5 leading-relaxed">
                                <li>Create the account at stripe.com in the name of the business, and describe the site openly as a Muslim marriage service.</li>
                                <li>In Stripe, open Developers, then API keys. Copy the secret key. The test key is shown when Stripe is in test mode (a sandbox).</li>
                                <li>
                                    Under Webhooks, add an endpoint with the address below and these events: customer.subscription.created, customer.subscription.updated and
                                    customer.subscription.deleted. Copy its signing secret.
                                    <code className="mt-1 block rounded-control bg-surface-alt px-3 py-2 text-sm break-all select-all">{webhookUrl}</code>
                                </li>
                                <li>Under Settings, Billing, save the Customer portal, so that members can change their card and download invoices.</li>
                                <li>There too, switch on the emails for receipts, failed payments and upcoming renewals.</li>
                            </ol>
                            <p className="mt-4 text-sm text-ink/70">Steps 2 to 5 are done once for test and once for live. When you change from Test to Live, all test memberships are removed from the site.</p>
                        </Panel>
                    </div>
                </div>
                <div>
                    <PrimaryButton disabled={processing}>{processing ? 'Saving…' : 'Save membership settings'}</PrimaryButton>
                </div>
            </form>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
