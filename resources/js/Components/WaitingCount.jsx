import { usePage } from '@inertiajs/react';

/** How many things wait on that page. */
export default function WaitingCount({ name, className = '' }) {
    const count = usePage().props.waiting[name] ?? 0;

    return (
        count > 0 && (
            <span className={`count bg-accent text-primary-deep ${className}`}>
                {count > 99 ? '99+' : count}
                <span className="sr-only"> waiting</span>
            </span>
        )
    );
}
