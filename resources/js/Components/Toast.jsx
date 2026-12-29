import { CheckCircleIcon } from '@heroicons/react/24/solid';
import { useEffect, useState } from 'react';

/** Tells what just happened, wherever on the page the member is, and leaves by itself. Clicks go through to the page below. */
export default function Toast({ message }) {
    const [shown, setShown] = useState(message);

    useEffect(() => {
        setShown(message);

        if (!message) {
            return undefined;
        }

        const timer = setTimeout(() => setShown(null), 7000);

        return () => clearTimeout(timer);
    }, [message]);

    return (
        <div role="status" className="pointer-events-none fixed inset-x-4 bottom-20 z-40 grid justify-items-center lg:bottom-6">
            {shown && (
                <p className="rise flex max-w-lg items-center gap-3 rounded-card bg-primary-deep px-5 py-4 text-surface shadow-2xl">
                    <CheckCircleIcon className="size-6 shrink-0 text-accent-light" aria-hidden="true" />
                    {shown}
                </p>
            )}
        </div>
    );
}
