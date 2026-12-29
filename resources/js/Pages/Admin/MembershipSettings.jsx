import Art from '@/Components/Art';
import ChoiceField from '@/Components/ChoiceField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BuildingLibraryIcon, CreditCardIcon, CurrencyPoundIcon, SparklesIcon } from '@heroicons/react/24/outline';
import { Head, router, useForm, usePage } from '@inertiajs/react';

const noKeys = { test_secret: '', test_webhook_secret: '', live_secret: '', live_webhook_secret: '' };

export default function MembershipSettings({ settings, saved, webhookUrl, status }) {
    const { data, setData, put, processing, errors, isDirty } = useForm({ ...settings, ...noKeys });
    const testPaymentError = usePage().props.errors.test_payment;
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
    const price = (name, label) => field(name, label, { type: 'number', step: '0.01', min: '1', max: '1000', inputMode: 'decimal', icon: CurrencyPoundIcon });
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
                    <p>Prices, discounts and your Stripe account.</p>
                </>
            }
            art={<Art icon={CreditCardIcon} />}
        >
            <Head title="Membership settings" />

            <form onSubmit={save} className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}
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
                        <Section title="Prices in pounds">
                            {price('monthly_price', 'Every month')}
                            {price('half_yearly_price', 'Every six months')}
                            {price('yearly_price', 'Every year')}
                            <p className="self-end text-sm text-ink/70">New prices are for new memberships. Current members keep the price they agreed to.</p>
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
                            <InputError message={testPaymentError} className="mt-3" />
                            <button type="button" className="btn-outline mt-4" disabled={!saved.test_secret || isDirty || processing} onClick={() => router.post(route('admin.test-payment.store'))}>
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
        </AuthenticatedLayout>
    );
}
