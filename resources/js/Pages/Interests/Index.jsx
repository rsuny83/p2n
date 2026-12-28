import Art from '@/Components/Art';
import EmptyState from '@/Components/EmptyState';
import InterestButton from '@/Components/InterestButton';
import MemberCard from '@/Components/MemberCard';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookmarkIcon, ChatBubbleLeftRightIcon, HeartIcon, InboxArrowDownIcon, PaperAirplaneIcon, XCircleIcon } from '@heroicons/react/24/outline';
import { Head, Link } from '@inertiajs/react';

const tabs = {
    received: { label: 'Received', icon: InboxArrowDownIcon, title: 'No open interests', text: 'When somebody is interested in you, you find them here and decide in peace.' },
    sent: { label: 'Sent', icon: PaperAirplaneIcon, title: 'You have not shown interest yet', text: 'Open a profile that speaks to you and press “Send interest”.' },
    mutual: { label: 'Mutual', icon: ChatBubbleLeftRightIcon, title: 'No mutual interest yet', text: 'As soon as you both say yes, you can write to each other.' },
    saved: { label: 'Saved', icon: BookmarkIcon, title: 'Nobody saved', text: 'Keep people here with the bookmark, and come back to them later. They do not hear about it.' },
    declined: { label: 'Declined', icon: XCircleIcon, title: 'Nobody here', text: 'People you said no to. You can still change your mind.' },
};

const pageUrl = (tab, page) => route('interests.index', { show: tab, page });

export default function Index({ tab, totals, members, pages, page, status }) {
    const empty = tabs[tab];

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Interests</h1>
                    <p>Nobody can write to you until you both say yes.</p>
                </>
            }
            art={<Art icon={HeartIcon} couple />}
        >
            <Head title="Interests" />

            <div className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}

                <nav aria-label="Interests" className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:mx-0 lg:px-0">
                    {Object.entries(tabs)
                        .filter(([key]) => key !== 'declined' || totals.declined > 0 || tab === 'declined')
                        .map(([key, { label, icon: Icon }]) => (
                            <Link key={key} href={pageUrl(key)} preserveScroll aria-current={key === tab ? 'page' : undefined} className="pill-tab">
                                <Icon className="size-5" aria-hidden="true" />
                                {label}
                                <span className="count">{totals[key]}</span>
                            </Link>
                        ))}
                </nav>

                {members.length > 0 ? (
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-5">
                        {members.map((member) => (
                            <MemberCard key={member.id} member={member}>
                                <InterestButton member={member} className="gap-x-1 gap-y-1 text-sm [&_a]:min-h-10 [&_a]:px-3 [&_button]:min-h-10 [&_button]:px-3 [&_span]:min-h-10" />
                            </MemberCard>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        icon={empty.icon}
                        couple={tab !== 'declined'}
                        title={empty.title}
                        action={
                            <Link href={route('members.index')} className="lift btn-primary">
                                Find a match
                            </Link>
                        }
                    >
                        {empty.text}
                    </EmptyState>
                )}

                <Pagination
                    paginator={{
                        current_page: page,
                        last_page: pages,
                        prev_page_url: page > 1 ? pageUrl(tab, page - 1) : null,
                        next_page_url: page < pages ? pageUrl(tab, page + 1) : null,
                    }}
                />
            </div>
        </AuthenticatedLayout>
    );
}
