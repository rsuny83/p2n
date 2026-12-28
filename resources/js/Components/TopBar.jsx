import ApplicationLogo from '@/Components/ApplicationLogo';
import UserMenu from '@/Components/UserMenu';
import { MagnifyingGlassIcon } from '@heroicons/react/24/outline';
import { router, usePage } from '@inertiajs/react';

/** Stays above every dashboard page: a search on the left, the person who is logged in on the right. */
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
            <UserMenu auth={auth} links={links} />
        </div>
    );
}
