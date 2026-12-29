import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/react';
import { BellIcon, ChatBubbleLeftRightIcon, ChevronRightIcon, ClipboardDocumentCheckIcon, CreditCardIcon, FlagIcon, HeartIcon, SparklesIcon, UserCircleIcon } from '@heroicons/react/24/outline';
import { Link, router, usePage, usePoll } from '@inertiajs/react';

/** Page name => how to say what waits there, for one and for more. */
const tasks = {
    'interests.index': { icon: HeartIcon, one: 'person is interested in you', more: 'people are interested in you' },
    'messages.index': { icon: ChatBubbleLeftRightIcon, one: 'unread message', more: 'unread messages' },
    'admin.reviews.index': { icon: ClipboardDocumentCheckIcon, one: 'profile to review', more: 'profiles to review' },
    'admin.reports.index': { icon: FlagIcon, one: 'open report', more: 'open reports' },
};

const noticeIcons = {
    interest: HeartIcon,
    message: ChatBubbleLeftRightIcon,
    suggestion: SparklesIcon,
    review: ClipboardDocumentCheckIcon,
    report: FlagIcon,
    membership: CreditCardIcon,
    account: UserCircleIcon,
};

function Circle({ icon: Icon }) {
    return (
        <span className="grid size-9 shrink-0 place-items-center rounded-full bg-surface-alt text-accent-dark">
            <Icon className="size-5" aria-hidden="true" />
        </span>
    );
}

/** The bell: what waits for an answer, and below it the latest news. */
export default function NotificationMenu() {
    const { waiting, notices } = usePage().props;
    const items = Object.entries(tasks).filter(([name]) => waiting[name] > 0);
    const total = items.reduce((sum, [name]) => sum + waiting[name], 0);
    const hasNews = total > 0 || notices.unread > 0;

    // So that the bell also moves while somebody stays on one page.
    usePoll(60000, { only: ['waiting', 'notices'] });

    const markAsRead = () =>
        notices.unread > 0 && router.patch(route('notices.update'), {}, { only: ['notices'], preserveScroll: true, preserveState: true, showProgress: false });

    return (
        <Menu as="div" className="relative">
            <MenuButton onClick={markAsRead} className="bar-button" aria-label={hasNews ? `Notifications, ${total + notices.unread} new` : 'Notifications'} title="Notifications">
                <BellIcon className="size-5.5" aria-hidden="true" />
                {hasNews && <span className="bar-dot" aria-hidden="true" />}
            </MenuButton>
            <MenuItems
                transition
                className="fixed inset-x-4 top-18 z-40 max-h-[75vh] overflow-y-auto rounded-card border border-line bg-panel p-2 text-ink shadow-xl shadow-primary-deep/20 transition duration-150 focus:outline-none data-closed:-translate-y-1 data-closed:opacity-0 sm:absolute sm:inset-x-auto sm:end-0 sm:top-full sm:mt-3 sm:w-96"
            >
                {items.length > 0 && <p className="px-3 pt-2 pb-3 font-display text-lg font-semibold text-primary">Waiting for you</p>}
                {items.map(([name, { icon, one, more }]) => (
                    <MenuItem key={name} as={Link} href={route(name)} className="user-menu-link">
                        <Circle icon={icon} />
                        <span className="grow">
                            <strong>{waiting[name]}</strong> {waiting[name] === 1 ? one : more}
                        </span>
                        <ChevronRightIcon className="size-4 text-accent-dark" aria-hidden="true" />
                    </MenuItem>
                ))}
                <p className={`px-3 pt-2 pb-3 font-display text-lg font-semibold text-primary ${items.length > 0 ? 'mt-2 border-t border-line pt-4' : ''}`}>Latest news</p>
                {notices.latest.map(({ id, icon, title, url, isNew, when }) => (
                    <MenuItem key={id} as={Link} href={url} className="user-menu-link">
                        <Circle icon={noticeIcons[icon] ?? BellIcon} />
                        <span className="min-w-0 grow">
                            <span className={`block break-words ${isNew ? 'font-semibold' : ''}`}>{title}</span>
                            <span className="block text-xs text-ink/70">{when}</span>
                        </span>
                        {isNew && <span className="size-2 shrink-0 rounded-full bg-accent" aria-label="New" />}
                    </MenuItem>
                ))}
                {notices.latest.length === 0 && <p className="px-3 pb-3 text-sm">Nothing new yet. What happens around your account appears here.</p>}
            </MenuItems>
        </Menu>
    );
}
