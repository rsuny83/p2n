import Art from '@/Components/Art';
import Field from '@/Components/Field';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BuildingLibraryIcon, CreditCardIcon, CurrencyPoundIcon, SparklesIcon } from '@heroicons/react/24/outline';
import { Head, useForm } from '@inertiajs/react';

export default function MembershipSettings({ settings, hasSecret, hasWebhookSecret, isTest, webhookUrl, status }) {
    const { data, setData, put, processing, errors } = useForm({ ...settings, stripe_secret: '', stripe_webhook_secret: '' });

    const save = (event) => {
        event.preventDefault();
        put(route('admin.membership-settings.update'), {
            preserveScroll: true,
            onSuccess: () => setData((current) => ({ ...current, stripe_secret: '', stripe_webhook_secret: '' })),
        });
    };

    const field = (name, label, props = {}) => (
        <Field id={name} label={label} value={data[name]} onChange={(event) => setData(name, event.target.value)} error={errors[name]} {...props} />
    );
    const price = (name, label) => field(name, label, { type: 'number', step: '0.01', min: '1', max: '1000', inputMode: 'decimal', icon: CurrencyPoundIcon });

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
                    </div>
                    <div className="page-stack">
                        <Section title="Stripe account">
                            <div className="grid gap-5 sm:col-span-2">
                                {hasSecret && (
                                    <p className="notice">{isTest ? 'Test mode: payments are only pretend, no real money moves.' : 'Live mode: real payments.'}</p>
                                )}
                                {field('stripe_secret', 'Secret key', {
                                    type: 'password',
                                    autoComplete: 'off',
                                    placeholder: 'sk_live_…',
                                    hint: hasSecret ? 'A key is saved. Leave this empty to keep it.' : 'It is stored encrypted and never shown again.',
                                })}
                                {field('stripe_webhook_secret', 'Signing secret', {
                                    type: 'password',
                                    autoComplete: 'off',
                                    placeholder: 'whsec_…',
                                    hint: hasWebhookSecret ? 'A signing secret is saved. Leave this empty to keep it.' : 'You get it in step 3 on this page.',
                                })}
                            </div>
                        </Section>
                        <Panel title="How to connect Stripe">
                            <ol className="grid list-decimal gap-3 ps-5 leading-relaxed">
                                <li>Create the account at stripe.com in the name of the business, and describe the site openly as a Muslim marriage service.</li>
                                <li>In Stripe, open Developers, then API keys. Copy the secret key.</li>
                                <li>
                                    Under Webhooks, add an endpoint with the address below and these events: customer.subscription.created, customer.subscription.updated and
                                    customer.subscription.deleted. Copy its signing secret.
                                    <code className="mt-1 block rounded-control bg-surface-alt px-3 py-2 text-sm break-all select-all">{webhookUrl}</code>
                                </li>
                                <li>Under Settings, Billing, save the Customer portal, so that members can change their card and download invoices.</li>
                                <li>There too, switch on the emails for receipts, failed payments and upcoming renewals.</li>
                            </ol>
                            <p className="mt-4 text-sm text-ink/70">Try it with a test key first. When you save the live key, test memberships are removed.</p>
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
