import { ArrowLeftIcon, ArrowRightIcon } from '@heroicons/react/24/outline';
import { Link } from '@inertiajs/react';

const step = 'inline-flex min-h-11 items-center gap-2 rounded-control border border-ink/15 bg-panel px-4 font-semibold text-primary transition hover:border-primary';

/** Previous and next for a Laravel paginator. */
export default function Pagination({ paginator }) {
    if (paginator.last_page === 1) {
        return null;
    }

    return (
        <nav aria-label="Pages" className="flex items-center justify-between gap-4">
            {paginator.prev_page_url ? (
                <Link href={paginator.prev_page_url} className={step}>
                    <ArrowLeftIcon className="size-4" aria-hidden="true" /> Previous
                </Link>
            ) : (
                <span />
            )}
            <span>
                Page {paginator.current_page} of {paginator.last_page}
            </span>
            {paginator.next_page_url ? (
                <Link href={paginator.next_page_url} className={step}>
                    Next <ArrowRightIcon className="size-4" aria-hidden="true" />
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
