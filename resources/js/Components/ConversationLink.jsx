import ProfileArch from '@/Components/ProfileArch';
import { Link } from '@inertiajs/react';

const time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit' });
const shortDay = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short' });

const when = (sentAt) => {
    const date = new Date(sentAt);

    return (date.toDateString() === new Date().toDateString() ? time : shortDay).format(date);
};

/** One conversation in a list: who it is with, the last message and how many are new. */
export default function ConversationLink({ conversation, isOpen = false }) {
    const { id, firstName, gender, photo, preview, isOwn, sentAt, unread } = conversation;

    return (
        <Link
            href={route('messages.show', id)}
            aria-current={isOpen ? 'page' : undefined}
            className="flex items-center gap-4 rounded-control p-3 transition hover:bg-surface-alt aria-[current=page]:bg-surface-alt"
        >
            <ProfileArch gender={gender} photoUrl={photo?.url} className="h-16 w-12.5 shrink-0" />
            <span className="min-w-0 grow">
                <span className="flex items-baseline justify-between gap-3">
                    <strong className="truncate font-display text-lg font-semibold text-primary">{firstName}</strong>
                    {sentAt && <span className="shrink-0 text-xs text-ink/70">{when(sentAt)}</span>}
                </span>
                <span className="flex items-center justify-between gap-3">
                    <span className={`truncate text-sm ${unread ? 'font-semibold' : 'text-ink/75'}`}>{preview ? `${isOwn ? 'You: ' : ''}${preview}` : 'Say salam'}</span>
                    {unread > 0 && <span className="count bg-accent text-primary-deep">{unread}</span>}
                </span>
            </span>
        </Link>
    );
}
