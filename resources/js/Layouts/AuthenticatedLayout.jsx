import ApplicationLogo from '@/Components/ApplicationLogo';
import ProfileArch from '@/Components/ProfileArch';
import TopBar from '@/Components/TopBar';
import WaitingCount from '@/Components/WaitingCount';
import { Dialog, DialogBackdrop, DialogPanel, DialogTitle } from '@headlessui/react';
import {
    AdjustmentsHorizontalIcon,
    ArrowRightStartOnRectangleIcon,
    Bars3Icon,
    BookOpenIcon,
    BuildingLibraryIcon,
    ChatBubbleLeftRightIcon,
    ChevronDoubleLeftIcon,
    ClipboardDocumentCheckIcon,
    Cog6ToothIcon,
    CreditCardIcon,
    CurrencyPoundIcon,
    EnvelopeIcon,
    FlagIcon,
    HeartIcon,
    HomeIcon,
    IdentificationIcon,
    MagnifyingGlassIcon,
    SparklesIcon,
    PrinterIcon,
    SwatchIcon,
    UsersIcon,
    XMarkIcon,
} from '@heroicons/react/24/outline';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

/** `tab` marks the links that also sit in the bar at the bottom of a phone. */
const linksFor = ({ member, can }, membership) =>
    [
        { name: 'dashboard', label: 'Dashboard', icon: HomeIcon, tab: 'Home', menu: true },
        member && { name: 'members.index', label: 'Find a match', icon: MagnifyingGlassIcon, active: 'members.*', tab: 'Search' },
        member?.isApproved && { name: 'interests.index', label: 'Interests', icon: HeartIcon, tab: 'Interests' },
        member?.wasApproved && { name: 'messages.index', label: 'Messages', icon: ChatBubbleLeftRightIcon, active: 'messages.*', tab: 'Messages' },
        member && { name: 'my-profile.show', label: 'My profile', icon: IdentificationIcon, active: 'my-profile.*', menu: true },
        member && membership.isOpen && { name: 'membership.show', label: 'Membership', icon: SparklesIcon, menu: true },
        can.reviewProfiles && { name: 'admin.reviews.index', label: 'Reviews', icon: ClipboardDocumentCheckIcon, active: 'admin.reviews.*', tab: 'Reviews' },
        can.manageMembers && { name: 'admin.members.index', label: 'Members', icon: UsersIcon },
        can.manageReports && { name: 'admin.reports.index', label: 'Reports', icon: FlagIcon, tab: 'Reports' },
        can.suggestMatches && { name: 'admin.suggestions.index', label: 'Match suggestions', icon: SparklesIcon },
        can.manageMosques && { name: 'admin.mosques.index', label: 'Mosque partners', icon: BuildingLibraryIcon },
        can.manageMosques && { name: 'admin.leaflets.index', label: 'Leaflets', icon: PrinterIcon },
        can.manageMemberships && { name: 'admin.memberships.index', label: 'Memberships', icon: CreditCardIcon },
        can.manageContent && { name: 'admin.content.index', label: 'Pages and stories', icon: BookOpenIcon, active: 'admin.content.*' },
        can.manageSettings && { name: 'admin.site-settings.edit', label: 'Site rules', icon: AdjustmentsHorizontalIcon },
        can.manageSettings && { name: 'admin.membership-settings.edit', label: 'Membership settings', icon: CurrencyPoundIcon },
        can.manageSettings && { name: 'admin.brand-settings.edit', label: 'Brand settings', icon: SwatchIcon },
        can.manageSettings && { name: 'admin.mail-settings.edit', label: 'Email settings', icon: EnvelopeIcon },
        { name: 'profile.edit', label: 'Settings', icon: Cog6ToothIcon, menu: true },
    ].filter(Boolean);

const currentPage = ({ name, active }) => (route().current(active ?? name) ? 'page' : undefined);

function NavLinks({ links, collapsed, ...props }) {
    return links.map((link) => (
        <Link
            key={link.name}
            href={route(link.name)}
            aria-current={currentPage(link)}
            title={collapsed ? link.label : undefined}
            className="nav-tab"
            {...props}
        >
            <link.icon className="size-5.5 shrink-0" aria-hidden="true" />
            <span className={collapsed ? 'sr-only' : 'truncate'}>{link.label}</span>
            <WaitingCount name={link.name} className={collapsed ? 'absolute start-8 top-1' : 'ms-auto'} />
        </Link>
    ));
}

function LogOut({ collapsed }) {
    return (
        <Link href={route('logout')} method="post" as="button" title={collapsed ? 'Log out' : undefined} className={`btn-accent w-full ${collapsed ? 'px-0' : ''}`}>
            <ArrowRightStartOnRectangleIcon className="size-5.5 shrink-0" aria-hidden="true" />
            <span className={collapsed ? 'sr-only' : ''}>Log out</span>
        </Link>
    );
}

export default function AuthenticatedLayout({ header, art, children }) {
    const { component, props } = usePage();
    const { auth, brand } = props;
    const [menuOpen, setMenuOpen] = useState(false);
    const [collapsed, setCollapsed] = useState(() => localStorage.getItem('sidebar') === 'collapsed');
    const links = linksFor(auth, props.membership);

    const toggleSidebar = () => {
        localStorage.setItem('sidebar', collapsed ? 'open' : 'collapsed');
        setCollapsed(!collapsed);
    };

    return (
        <div
            className={`dashboard min-h-screen bg-surface text-ink transition-[grid-template-columns] duration-300 lg:grid ${collapsed ? 'lg:grid-cols-[5.5rem_1fr]' : 'lg:grid-cols-[17rem_1fr]'}`}
        >
            <aside className="sticky top-0 isolate hidden h-screen flex-col overflow-hidden bg-primary-dark text-surface lg:flex">
                <span className="lattice absolute inset-0 -z-10 text-accent/8" aria-hidden="true" />
                <div className={`flex items-center gap-3 p-4 ${collapsed ? 'flex-col' : ''}`}>
                    <a href="/" aria-label={brand.name} className="flex min-w-0 grow items-center gap-3">
                        <span className="shrink-0 rounded-control bg-surface p-1.5">
                            <ApplicationLogo className="h-9 w-auto" />
                        </span>
                        {!collapsed && <span className="truncate font-display text-lg font-semibold">{brand.name}</span>}
                    </a>
                    <button
                        type="button"
                        onClick={toggleSidebar}
                        aria-expanded={!collapsed}
                        aria-label={collapsed ? 'Open the side menu' : 'Close the side menu'}
                        title={collapsed ? 'Open the side menu' : 'Close the side menu'}
                        className="grid size-10 shrink-0 place-items-center rounded-control text-accent-light transition hover:bg-surface/10"
                    >
                        <ChevronDoubleLeftIcon className={`size-5 transition-transform duration-300 ${collapsed ? 'rotate-180' : ''}`} aria-hidden="true" />
                    </button>
                </div>

                {/* The scrollbar sits on the left, so that the open page's tab still joins the page. */}
                <div dir="rtl" className="min-h-0 grow overflow-y-auto overflow-x-hidden pb-2">
                    <div dir="ltr">
                        {!collapsed && (
                            <div className="px-6 pt-2 pb-7 text-center [@media(height<50rem)]:pb-2">
                                <ProfileArch gender={auth.member?.gender} photoUrl={auth.member?.photoUrl} initial={auth.user.name.charAt(0)} className="mx-auto mb-4 h-39 w-30 [@media(height<50rem)]:mb-2 [@media(height<50rem)]:h-26 [@media(height<50rem)]:w-20" />
                                <p className="truncate font-display text-lg font-semibold">{auth.user.name}</p>
                                <p className="truncate text-sm text-surface/75 [@media(height<50rem)]:hidden">{auth.user.email}</p>
                            </div>
                        )}
                        <nav aria-label="Dashboard" className="grid gap-1 ps-4 pt-4">
                            <NavLinks links={links} collapsed={collapsed} />
                        </nav>
                    </div>
                </div>

                <div className="border-t border-surface/15 p-4">
                    <LogOut collapsed={collapsed} />
                </div>
            </aside>

            <div className="min-w-0 max-lg:pb-20">
                <TopBar links={links.filter(({ menu }) => menu)} />
                {header && (
                    <header className="page-header">
                        <div>{header}</div>
                        {art && <div className="max-sm:hidden">{art}</div>}
                    </header>
                )}
                <main key={component} className="rise">
                    {children}
                </main>
            </div>

            <nav aria-label="Main pages" className="fixed inset-x-0 bottom-0 z-30 flex border-t border-line bg-panel pb-[env(safe-area-inset-bottom)] lg:hidden">
                {links
                    .filter(({ tab }) => tab)
                    .map((link) => (
                        <Link key={link.name} href={route(link.name)} aria-current={currentPage(link)} className="phone-tab">
                            <link.icon className="size-6" aria-hidden="true" />
                            {link.tab}
                            <WaitingCount name={link.name} className="absolute start-1/2 top-1.5 ms-1.5" />
                        </Link>
                    ))}
                <button type="button" onClick={() => setMenuOpen(true)} className="phone-tab">
                    <Bars3Icon className="size-6" aria-hidden="true" />
                    Menu
                </button>
            </nav>

            <Dialog open={menuOpen} onClose={setMenuOpen} className="relative z-50 lg:hidden">
                <DialogBackdrop transition className="fixed inset-0 bg-primary-deep/60 transition duration-200 data-closed:opacity-0" />
                <DialogPanel
                    transition
                    className="fixed inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-primary-dark p-5 text-surface transition duration-200 ease-out data-closed:translate-y-full"
                >
                    <div className="flex items-start justify-between gap-4 px-4 pb-4">
                        <div className="min-w-0">
                            <DialogTitle className="truncate font-display text-xl font-semibold">{auth.user.name}</DialogTitle>
                            <p className="truncate text-sm text-surface/75">{auth.user.email}</p>
                        </div>
                        <button type="button" onClick={() => setMenuOpen(false)} aria-label="Close menu" className="grid size-10 place-items-center">
                            <XMarkIcon className="size-6" aria-hidden="true" />
                        </button>
                    </div>
                    <nav aria-label="All pages" className="grid gap-1">
                        <NavLinks links={links} onClick={() => setMenuOpen(false)} />
                    </nav>
                    <div className="mt-4">
                        <LogOut />
                    </div>
                </DialogPanel>
            </Dialog>
        </div>
    );
}
