import ProfileArch from '@/Components/ProfileArch';
import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/react';
import { ArrowRightStartOnRectangleIcon, ChevronDownIcon } from '@heroicons/react/24/outline';
import { Link } from '@inertiajs/react';

/** The member's photo, role and name with their own pages below. Looks like <x-user-menu> on the website. */
export default function UserMenu({ auth, links }) {
    const { user, member } = auth;

    return (
        <Menu as="div" className="relative ms-auto shrink-0">
            <MenuButton className="user-chip">
                <span className="user-photo">
                    {member?.photoUrl ? (
                        <img src={member.photoUrl} alt="" width="44" height="44" className="size-full object-cover object-top" />
                    ) : member ? (
                        <svg className="size-full" aria-hidden="true">
                            <use href={`#portrait-${member.gender === 'female' ? 'bride' : 'groom'}`} />
                        </svg>
                    ) : (
                        user.name.charAt(0).toUpperCase()
                    )}
                </span>
                <span className="text-start leading-tight max-sm:sr-only">
                    <span className="block text-xs font-medium text-ink/70">{user.role}</span>
                    <span className="block max-w-36 truncate font-display text-base font-semibold text-primary">{user.name}</span>
                </span>
                <ChevronDownIcon className="size-4 text-accent-dark transition max-sm:hidden" aria-hidden="true" />
            </MenuButton>
            <MenuItems
                transition
                className="absolute end-0 top-full z-40 mt-3 w-64 rounded-card border border-line bg-panel p-2 text-ink shadow-xl shadow-primary-deep/20 transition duration-150 focus:outline-none data-closed:-translate-y-1 data-closed:opacity-0"
            >
                {links.map((link) => (
                    <MenuItem key={link.name} as={Link} href={route(link.name)} className="user-menu-link">
                        <link.icon className="size-5 text-accent-dark" aria-hidden="true" />
                        {link.label}
                    </MenuItem>
                ))}
                <div className="mt-2 border-t border-line pt-2">
                    <MenuItem as={Link} href={route('logout')} method="post" className="user-menu-link w-full">
                        <ArrowRightStartOnRectangleIcon className="size-5 text-accent-dark" aria-hidden="true" />
                        Log out
                    </MenuItem>
                </div>
            </MenuItems>
        </Menu>
    );
}
