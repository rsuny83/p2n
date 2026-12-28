import ApplicationLogo from '@/Components/ApplicationLogo';
import NotificationMenu from '@/Components/NotificationMenu';
import UserMenu from '@/Components/UserMenu';
import WaitingCount from '@/Components/WaitingCount';
import { BookmarkIcon, CalendarDaysIcon, ChatBubbleLeftRightIcon, GlobeAltIcon, MagnifyingGlassIcon, QuestionMarkCircleIcon } from '@heroicons/react/24/outline';
import { Link, router, usePage } from '@inertiajs/react';

const dayFormat = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
const hijriFormat = new Intl.DateTimeFormat('en-GB-u-ca-islamic-umalqura', { day: 'numeric', month: 'long', year: 'numeric' });

/** Today in both calendars. */
function Today() {
    const now = new Date();

    return (
        <p className="flex items-center gap-3 border-e border-line pe-5 text-sm leading-tight whitespace-nowrap max-xl:hidden" title="Islamic date by the Umm al-Qura calendar. Your mosque may differ by a day.">
            <CalendarDaysIcon className="size-5.5 text-accent-dark" aria-hidden="true" />
            <span>
                <strong className="block font-semibold text-primary">{hijriFormat.format(now)}</strong>
                <span className="text-ink/70">{dayFormat.format(now)}</span>
            </span>
        </p>
    );
}

/** Stays above every dashboard page: a search on the left, then shortcuts and the person who is logged in. */
export default function TopBar({ links }) {
    const { auth, brand, filters, search } = usePage().props;

    // The team looks through all profiles, members through the people they can meet.
    const target = auth.can.reviewProfiles
        ? { page: 'admin.reviews.index', field: 'search', placeholder: 'Name, email or town', value: search }
        : auth.member?.isApproved && { page: 'members.index', field: 'keyword', placeholder: 'First name, town or job', value: filters?.keyword };

    const submit = (event) => {
        event.preventDefault();
        const text = new FormData(event.currentTarget).get(target.field).trim();
        router.get(route(target.page), text ? { [target.field]: text } : {});
    };

    return (
        <div className="top-bar">
            <a href="/" className="shrink-0 lg:hidden" aria-label={brand.name}>
                <ApplicationLogo className="h-10 w-auto" />
            </a>
            {target && (
                <form role="search" onSubmit={submit} className="control min-w-0 grow sm:max-w-md">
                    <MagnifyingGlassIcon className="control-icon" aria-hidden="true" />
                    <input
                        key={target.value ?? ''}
                        type="search"
                        name={target.field}
                        aria-label={`Search: ${target.placeholder}`}
                        placeholder={target.placeholder}
                        defaultValue={target.value ?? ''}
                        maxLength="60"
                        enterKeyHint="search"
                        className="control-input"
                    />
                </form>
            )}
            <div className="ms-auto flex shrink-0 items-center gap-1 sm:gap-2">
                <Today />
                {auth.member?.isApproved && (
                    <Link href={route('interests.index', { show: 'saved' })} className="bar-button max-md:hidden" aria-label="Saved members" title="Saved members">
                        <BookmarkIcon className="size-5.5" aria-hidden="true" />
                    </Link>
                )}
                {auth.member?.wasApproved && (
                    <Link href={route('messages.index')} className="bar-button max-md:hidden" aria-label="Messages" title="Messages">
                        <ChatBubbleLeftRightIcon className="size-5.5" aria-hidden="true" />
                        <WaitingCount name="messages.index" className="absolute -end-1 -top-1" />
                    </Link>
                )}
                {auth.member ? (
                    <a href={route('faqs')} className="bar-button max-md:hidden" aria-label="Help" title="Help">
                        <QuestionMarkCircleIcon className="size-5.5" aria-hidden="true" />
                    </a>
                ) : (
                    <a href={route('home')} target="_blank" rel="noopener" className="bar-button max-md:hidden" aria-label="Open the website" title="Open the website">
                        <GlobeAltIcon className="size-5.5" aria-hidden="true" />
                    </a>
                )}
                <NotificationMenu />
                <span className="mx-1 h-9 border-s border-line max-sm:hidden" aria-hidden="true" />
                <UserMenu auth={auth} links={links} />
            </div>
        </div>
    );
}
