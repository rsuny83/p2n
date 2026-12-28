import { BookmarkIcon } from '@heroicons/react/24/outline';
import { BookmarkIcon as BookmarkSolidIcon } from '@heroicons/react/24/solid';
import { router } from '@inertiajs/react';
import { useState } from 'react';

/** Keeps somebody in the member's own list. The other person does not hear about it. */
export default function SaveButton({ member, className = '' }) {
    const [isSaved, setIsSaved] = useState(member.isSaved);
    const Icon = isSaved ? BookmarkSolidIcon : BookmarkIcon;

    const toggle = () => {
        setIsSaved(!isSaved);
        router.visit(route(isSaved ? 'favorites.destroy' : 'favorites.store', member.id), {
            method: isSaved ? 'delete' : 'post',
            preserveScroll: true,
            preserveState: true,
            onError: () => setIsSaved(isSaved),
        });
    };

    return (
        <button
            type="button"
            aria-pressed={isSaved}
            aria-label={isSaved ? `Remove ${member.firstName} from your saved members` : `Save ${member.firstName}`}
            title={isSaved ? 'Saved' : 'Save'}
            onClick={toggle}
            className={`grid size-11 place-items-center rounded-full border border-ink/15 bg-panel text-accent-dark transition hover:border-primary hover:text-primary active:scale-90 ${className}`}
        >
            <Icon className="size-5" aria-hidden="true" />
        </button>
    );
}
