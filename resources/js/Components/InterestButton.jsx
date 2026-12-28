import { ChatBubbleLeftRightIcon, CheckIcon, HeartIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

/** The next step between two people, whatever happened so far. `light` is for dark backgrounds. */
export default function InterestButton({ member, light = false, className = '' }) {
    const { id, firstName, interest } = member;
    const [busy, setBusy] = useState(false);
    const quiet = `link-underline ${light ? 'text-surface' : 'text-primary'}`;

    const send = (method, data = {}) =>
        router.visit(route(`interests.${{ post: 'store', patch: 'update', delete: 'destroy' }[method]}`, id), {
            method,
            data,
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });

    const button = (label, Icon, onClick, style = 'btn-accent') => (
        <button type="button" disabled={busy} onClick={onClick} className={`lift ${style}`}>
            <Icon className="size-5" aria-hidden="true" />
            {label}
        </button>
    );

    return (
        <div className={`flex flex-wrap items-center gap-x-5 gap-y-3 ${className}`}>
            {interest === 'none' && button('Send interest', HeartIcon, () => send('post'))}

            {interest === 'sent' && (
                <>
                    <span className="flex min-h-12 items-center gap-2 font-semibold">
                        <CheckIcon className={`size-5 ${light ? 'text-accent-light' : 'text-accent-dark'}`} aria-hidden="true" />
                        Interest sent
                    </span>
                    <button type="button" disabled={busy} onClick={() => send('delete')} className={quiet}>
                        Take back
                    </button>
                </>
            )}

            {interest === 'received' && (
                <>
                    {button('Accept', HeartIcon, () => send('patch', { answer: 'accept' }))}
                    <button type="button" disabled={busy} onClick={() => send('patch', { answer: 'decline' })} className={`flex min-h-12 items-center gap-1.5 font-semibold ${light ? 'text-surface' : 'text-primary'}`}>
                        <XMarkIcon className="size-5" aria-hidden="true" />
                        Decline
                    </button>
                </>
            )}

            {interest === 'mutual' && (
                <Link href={route('messages.show', id)} className="lift btn-accent">
                    <ChatBubbleLeftRightIcon className="size-5" aria-hidden="true" />
                    Write to {firstName}
                </Link>
            )}

            {interest === 'declined' && button('Accept after all', HeartIcon, () => send('patch', { answer: 'accept' }), light ? 'btn-accent' : 'btn-outline')}

            {interest === 'not_accepted' && <span className="flex min-h-12 items-center">Not accepted this time.</span>}
        </div>
    );
}
