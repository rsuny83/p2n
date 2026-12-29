import { LockOpenIcon } from '@heroicons/react/24/outline';
import { Link } from '@inertiajs/react';

/** Says what a membership adds in this place, with the way to it. */
export default function MembershipNote({ children, className = '' }) {
    return (
        <div className={`flex flex-wrap items-center gap-x-5 gap-y-3 rounded-control bg-surface-alt p-4 ${className}`}>
            <LockOpenIcon className="size-7 shrink-0 text-accent-dark" aria-hidden="true" />
            <p className="min-w-48 flex-1">{children}</p>
            <Link href={route('membership.show')} className="lift btn-accent">
                See membership
            </Link>
        </div>
    );
}
