import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/react';
import { BellIcon, ChatBubbleLeftRightIcon, ChevronRightIcon, ClipboardDocumentCheckIcon, FlagIcon, HeartIcon } from '@heroicons/react/24/outline';
import { Link, usePage } from '@inertiajs/react';

/** Page name => how to say what waits there, for one and for more. */
const news = {
    'interests.index': { icon: HeartIcon, one: 'person is interested in you', more: 'people are interested in you' },
    'messages.index': { icon: ChatBubbleLeftRightIcon, one: 'unread message', more: 'unread messages' },
    'admin.reviews.index': { icon: ClipboardDocumentCheckIcon, one: 'profile to review', more: 'profiles to review' },
    'admin.reports.index': { icon: FlagIcon, one: 'open report', more: 'open reports' },
};

/** The bell: everything that waits for an answer, each with a link to it. */
export default function NotificationMenu() {
    const { waiting } = usePage().props;
    const items = Object.entries(news).filter(([name]) => waiting[name] > 0);
    const total = items.reduce((sum, [name]) => sum + waiting[name], 0);

    return (
        <Menu as="div" className="relative">
            <MenuButton className="bar-button" aria-label={total > 0 ? `Notifications, ${total} new` : 'Notifications'} title="Notifications">
                <BellIcon className="size-5.5" aria-hidden="true" />
                {total > 0 && <span className="bar-dot" aria-hidden="true" />}
            </MenuButton>
            <MenuItems
                transition
                className="fixed inset-x-4 top-18 z-40 rounded-card border border-line bg-panel p-2 text-ink shadow-xl shadow-primary-deep/20 transition duration-150 focus:outline-none data-closed:-translate-y-1 data-closed:opacity-0 sm:absolute sm:inset-x-auto sm:end-0 sm:top-full sm:mt-3 sm:w-80"
            >
                <p className="px-3 pt-2 pb-3 font-display text-lg font-semibold text-primary">Waiting for you</p>
                {items.map(([name, { icon: Icon, one, more }]) => (
                    <MenuItem key={name} as={Link} href={route(name)} className="user-menu-link">
                        <span className="grid size-9 shrink-0 place-items-center rounded-full bg-surface-alt text-accent-dark">
                            <Icon className="size-5" aria-hidden="true" />
                        </span>
                        <span className="grow">
                            <strong>{waiting[name]}</strong> {waiting[name] === 1 ? one : more}
                        </span>
                        <ChevronRightIcon className="size-4 text-accent-dark" aria-hidden="true" />
                    </MenuItem>
                ))}
                {items.length === 0 && <p className="px-3 pb-3 text-sm">You are up to date, alhamdulillah.</p>}
            </MenuItems>
        </Menu>
    );
}
