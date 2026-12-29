import Art from '@/Components/Art';
import DangerButton from '@/Components/DangerButton';
import Panel from '@/Components/Panel';
import SecondaryButton from '@/Components/SecondaryButton';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ArrowUturnLeftIcon, CheckCircleIcon, CheckIcon, CreditCardIcon, GiftIcon, LockClosedIcon, MinusIcon, SparklesIcon, TicketIcon } from '@heroicons/react/24/outline';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const day = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

const comparison = (freeMatches) => [
    ['Your profile, photos and photo privacy', true, true],
    ['Browse members, filter by age and town', true, true],
    ['Send and receive interests', true, true],
    ['Answer when somebody writes to you', true, true],
    ['Block and report', true, true],
    ['Matches chosen for you', freeMatches === 0 ? false : `${freeMatches} at a time`, 'All of them'],
    ['Best matches first in the search', false, true],
    ['Filter by practice, education, family and more', false, true],
    ['Start conversations after mutual interest', false, 'Unlimited'],
];

function Mark({ value }) {
    if (typeof value === 'string') {
        return <span className="text-sm font-semibold">{value}</span>;
    }

    const Icon = value ? CheckIcon : MinusIcon;

    return (
        <>
            <Icon className={`mx-auto size-5 ${value ? 'stroke-2 text-primary' : 'text-ink/35'}`} aria-hidden="true" />
            <span className="sr-only">{value ? 'Included' : 'Not included'}</span>
        </>
    );
}

function Comparison({ freeMatches }) {
    return (
        <Panel title="What is included">
            <table className="w-full">
                <thead>
                    <tr className="text-sm">
                        <th className="pb-2 text-start font-semibold">Everybody gets the same membership</th>
                        <th className="w-20 pb-2 text-center font-semibold">Free</th>
                        <th className="w-24 pb-2 text-center font-semibold text-primary">Member</th>
                    </tr>
                </thead>
                <tbody>
                    {comparison(freeMatches).map(([feature, free, full]) => (
                        <tr key={feature} className="border-t border-line">
                            <th className="py-2.5 pe-3 text-start font-normal">{feature}</th>
                            <td className="text-center">
                                <Mark value={free} />
                            </td>
                            <td className="text-center">
                                <Mark value={full} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}

function Offer({ offer, busy, disabled, onChoose }) {
    const { label, tagline, badge, features, isBest, period, price, firstPrice, perMonth, saving } = offer;
    const isReduced = firstPrice !== price;

    return (
        <li className="plan" data-best={isBest || undefined}>
            {isBest && <span className="lattice absolute inset-0 -z-10 rounded-card text-accent/12" aria-hidden="true" />}
            {badge && <p className="plan-badge">{badge}</p>}
            <div className="flex min-h-8 items-start justify-between gap-3">
                <h2 className="plan-name">{label}</h2>
                {saving > 0 && <span className="plan-saving">Save {saving}%</span>}
            </div>
            <p className="mt-2 leading-relaxed opacity-80 md:min-h-13">{tagline}</p>
            <p className="mt-6 flex flex-wrap items-baseline gap-2.5">
                <strong className="plan-price">{firstPrice}</strong>
                {isReduced && (
                    <s className="text-lg opacity-70">
                        <span className="sr-only">instead of </span>
                        {price}
                    </s>
                )}
            </p>
            <p className="mt-3">{isReduced ? `for the first ${period}` : `every ${period}`}</p>
            <p className="mt-1 text-sm md:min-h-10">
                {isReduced && (
                    <span className="block font-semibold">
                        Then {price} every {period}.
                    </span>
                )}
                <span className="opacity-80">{perMonth && `Normally ${perMonth} a month. `}Renews until you cancel.</span>
            </p>
            <button type="button" disabled={busy || disabled} onClick={onChoose} className={`lift mt-6 ${isBest ? 'btn-accent' : 'btn-primary'} disabled:opacity-50`}>
                {busy ? 'Opening…' : `Choose ${label}`}
            </button>
            {features.length > 0 && (
                <ul className="plan-features">
                    {features.map((feature) => (
                        <li key={feature}>
                            <CheckCircleIcon aria-hidden="true" />
                            {feature}
                        </li>
                    ))}
                </ul>
            )}
        </li>
    );
}

function Current({ membership, onCancel }) {
    const { label, period, price, renewsAt, endsAt, hasPaymentProblem } = membership;

    return (
        <section className="relative isolate overflow-hidden rounded-card bg-primary p-6 text-surface sm:p-8">
            <span className="lattice absolute inset-0 -z-10 text-accent/12" aria-hidden="true" />
            <p className="flex items-center gap-2 font-semibold text-accent-light">
                <SparklesIcon className="size-5" aria-hidden="true" />
                {hasPaymentProblem ? 'Payment needed' : endsAt ? 'Cancelled' : 'Full member'}
            </p>
            <h2 className="mt-2 text-3xl font-semibold">{label}</h2>
            <p className="mt-3 text-surface/90">
                {hasPaymentProblem
                    ? 'Your last payment did not go through. Please check your card, then your membership opens again.'
                    : endsAt
                      ? `Everything stays open until ${day.format(new Date(endsAt))}. No more payments will be taken.`
                      : `${renewsAt ? `Renews on ${day.format(new Date(renewsAt))}` : 'Renews'}${price ? ` for ${price}, then every ${period}` : ''}.`}
            </p>
            <div className="mt-6 flex flex-wrap items-center gap-3">
                {endsAt && !hasPaymentProblem && (
                    <button type="button" onClick={() => router.patch(route('membership.update'), {}, { preserveScroll: true })} className="lift btn-accent">
                        Keep my membership
                    </button>
                )}
                <a href={route('membership.billing')} className={`lift ${endsAt && !hasPaymentProblem ? 'px-3 font-semibold underline underline-offset-4' : 'btn-accent'}`}>
                    <CreditCardIcon className="me-1 inline size-5" aria-hidden="true" />
                    Card and invoices
                </a>
                {!endsAt && (
                    <button type="button" onClick={onCancel} className="min-h-11 px-3 font-semibold underline underline-offset-4">
                        Cancel membership
                    </button>
                )}
            </div>
        </section>
    );
}

export default function Show({ isOpen, isApproved, current: membership, offers, discount, code, freeMatches, status }) {
    const { errors } = usePage().props;
    const [busy, setBusy] = useState(null);
    const [cancelling, setCancelling] = useState(false);

    const choose = (plan) =>
        router.post(route('membership.store'), { plan, code: code.problem ? '' : code.typed }, { preserveScroll: true, onStart: () => setBusy(plan), onFinish: () => setBusy(null) });

    const applyCode = (event) => {
        event.preventDefault();
        const typed = new FormData(event.currentTarget).get('code').trim();
        router.get(route('membership.show'), typed ? { code: typed } : {}, { preserveScroll: true, preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Membership</h1>
                    <p>One membership with everything included. The same price for brothers and sisters.</p>
                </>
            }
            art={<Art icon={SparklesIcon} couple />}
        >
            <Head title="Membership" />

            <div className="page-body">
                {errors.payment && (
                    <p role="alert" className="rounded-control border border-danger/25 bg-danger/5 p-4">
                        {errors.payment}
                    </p>
                )}
                {!isOpen && !membership && <p className="notice">Payments are not open yet. Until then every feature is free for you.</p>}
                {isOpen && !membership && !isApproved && <p className="notice">You can choose a plan as soon as our team has approved your profile.</p>}

                {membership ? (
                    <div className="page-columns items-start">
                        <Current membership={membership} onCancel={() => setCancelling(true)} />
                        <Comparison freeMatches={freeMatches} />
                    </div>
                ) : (
                    <>
                        {discount && (
                            <p className="flex items-center gap-4 rounded-control bg-surface-alt p-4">
                                <GiftIcon className="size-7 shrink-0 text-accent-dark" aria-hidden="true" />
                                <span>
                                    <strong className="block">{discount.percent}% off your first payment</strong>
                                    <span className="text-sm">{discount.reason}. After that you pay the standard price.</span>
                                </span>
                            </p>
                        )}
                        <ul className="plans">
                            {offers.map((offer) => (
                                <Offer
                                    key={offer.plan}
                                    offer={offer}
                                    busy={busy === offer.plan}
                                    disabled={!isOpen || !isApproved || busy !== null}
                                    onChoose={() => choose(offer.plan)}
                                />
                            ))}
                        </ul>
                        <div className="page-columns items-start">
                            <Comparison freeMatches={freeMatches} />
                            <div className="page-stack">
                                <Panel title="Do you have a code?">
                                    <form onSubmit={applyCode} className="flex gap-3">
                                        <div className="control grow">
                                            <TicketIcon className="control-icon" aria-hidden="true" />
                                            <input
                                                key={code.typed}
                                                name="code"
                                                defaultValue={code.typed}
                                                maxLength="30"
                                                autoCapitalize="characters"
                                                autoComplete="off"
                                                spellCheck="false"
                                                placeholder="Discount code"
                                                aria-label="Discount code"
                                                aria-describedby={code.problem ? 'code-problem' : undefined}
                                                className="control-input uppercase placeholder:normal-case"
                                            />
                                        </div>
                                        <button className="btn-outline">Use code</button>
                                    </form>
                                    {code.typed && !code.problem && discount && (
                                        <p role="status" className="mt-2 flex items-center gap-2 text-sm font-semibold text-primary">
                                            <CheckCircleIcon className="size-5 shrink-0" aria-hidden="true" />
                                            This code works: {discount.percent}% off your first payment.
                                        </p>
                                    )}
                                    {code.problem && (
                                        <p id="code-problem" role="alert" className="mt-2 text-sm text-danger">
                                            {code.problem}
                                        </p>
                                    )}
                                </Panel>
                                <Panel title="Before you pay">
                                    <ul className="grid gap-3">
                                        {[
                                            [LockClosedIcon, 'You pay on the secure page of Stripe. We never see or store your card number.'],
                                            [CheckIcon, 'Cancel here at any time. Your membership then stays open until the last day you paid for.'],
                                            [CreditCardIcon, 'It renews by itself at the standard price until you cancel.'],
                                            [ArrowUturnLeftIcon, 'Fees are generally not refunded, except where UK consumer law gives you the right to a refund, or in exceptional circumstances.'],
                                        ].map(([Icon, text]) => (
                                            <li key={text} className="flex gap-3">
                                                <Icon className="mt-0.5 size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                                                {text}
                                            </li>
                                        ))}
                                    </ul>
                                </Panel>
                            </div>
                        </div>
                    </>
                )}
            </div>

            <Sheet open={cancelling} onClose={() => setCancelling(false)} icon={CreditCardIcon} title="Cancel your membership?">
                <p className="mt-3">
                    No more payments will be taken.{membership?.renewsAt && ` Everything stays open until ${day.format(new Date(membership.renewsAt))}.`} Your profile, interests and
                    conversations are kept, and you can still answer people who wrote to you first.
                </p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <DangerButton onClick={() => router.delete(route('membership.destroy'), { preserveScroll: true, onFinish: () => setCancelling(false) })}>Cancel membership</DangerButton>
                    <SecondaryButton onClick={() => setCancelling(false)}>Keep it</SecondaryButton>
                </div>
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
