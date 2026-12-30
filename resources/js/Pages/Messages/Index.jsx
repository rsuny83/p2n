import Art from '@/Components/Art';
import ConversationLink from '@/Components/ConversationLink';
import InputError from '@/Components/InputError';
import MembershipNote from '@/Components/MembershipNote';
import ProfileArch from '@/Components/ProfileArch';
import SafetyMenu from '@/Components/SafetyMenu';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ArrowLeftIcon, ChatBubbleLeftRightIcon, LightBulbIcon, PaperAirplaneIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm, usePoll } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const openers = ['Assalamu alaikum, how are you?', 'Assalamu alaikum, thank you for accepting my interest.', 'What matters most to you in a marriage?'];

const time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit' });
const day = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
const isToday = (date) => date.toDateString() === new Date().toDateString();

function ConversationList({ conversations, partner }) {
    return (
        <nav aria-label="Conversations" className={`min-h-0 min-w-0 flex-col border-line lg:flex lg:border-e ${partner ? 'hidden' : 'flex'}`}>
            <h1 className="border-b border-line px-5 py-5 text-2xl font-semibold text-primary">Messages</h1>
            <ul className="min-h-0 grow overflow-y-auto p-2">
                {conversations.map((conversation) => (
                    <li key={conversation.id}>
                        <ConversationLink conversation={conversation} isOpen={conversation.id === partner?.id} />
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function Chat({ partner, chat, questionsToAsk, reportReasons, status }) {
    const { messages, hasMore, nextLimit, seenUntil, mayWrite } = chat;
    const { data, setData, post, processing, errors, reset } = useForm({ body: '' });
    const [showsQuestions, setShowsQuestions] = useState(false);
    const end = useRef(null);
    const input = useRef(null);
    const lastId = messages.at(-1)?.id;
    const lastOwnId = messages.findLast(({ isOwn }) => isOwn)?.id;

    // Stay at the newest message, also when one arrives.
    useEffect(() => {
        end.current?.scrollIntoView({ block: 'end' });
    }, [lastId, partner.id]);

    const send = (event) => {
        event?.preventDefault();

        if (data.body.trim() === '' || processing) {
            return;
        }

        post(route('messages.store', partner.id), {
            only: ['chat', 'conversations', 'waiting', 'status'],
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => reset(),
            onFinish: () => input.current?.focus(),
        });
    };

    const ask = (question) => {
        setData('body', [data.body.trim(), question].filter(Boolean).join(' '));
        setShowsQuestions(false);
        input.current?.focus();
    };

    return (
        <section aria-label={`Conversation with ${partner.firstName}`} className="flex min-h-0 min-w-0 flex-col">
            <header className="flex items-center gap-4 border-b border-line px-4 py-3 sm:px-6">
                <Link href={route('messages.index')} aria-label="All conversations" className="grid size-10 place-items-center text-primary lg:hidden">
                    <ArrowLeftIcon className="size-5" aria-hidden="true" />
                </Link>
                <ProfileArch gender={partner.gender} photoUrl={partner.photo?.url} className="h-14 w-11 shrink-0" />
                <div className="min-w-0 grow">
                    <h2 className="truncate text-xl font-semibold text-primary">{partner.firstName}</h2>
                    <Link href={route('members.show', partner.id)} className="link-underline text-sm">
                        Open profile
                    </Link>
                </div>
                <SafetyMenu member={partner} reasons={reportReasons} isMutual />
            </header>

            {status && (
                <p role="status" className="bg-surface-alt px-6 py-3 text-sm font-medium">
                    {status}
                </p>
            )}

            <div className="relative isolate min-h-0 grow overflow-y-auto bg-surface px-4 py-6 sm:px-6">
                {hasMore && (
                    <p className="mb-6 text-center">
                        <Link href={route('messages.show', { profile: partner.id, limit: nextLimit })} only={['chat']} preserveState preserveScroll className="link-underline text-primary">
                            Show earlier messages
                        </Link>
                    </p>
                )}

                {messages.length === 0 && (
                    <div className="grid min-h-full place-content-center justify-items-center gap-5 text-center">
                        <Art icon={ChatBubbleLeftRightIcon} couple size="lg" />
                        <p className="max-w-sm">You both said yes, alhamdulillah. {mayWrite ? 'How would you like to begin?' : `As soon as ${partner.firstName} writes, you can answer here for free.`}</p>
                        <div className="flex max-w-lg flex-wrap justify-center gap-2">
                            {mayWrite && openers.map((text) => (
                                <button
                                    key={text}
                                    type="button"
                                    onClick={() => {
                                        setData('body', text);
                                        input.current?.focus();
                                    }}
                                    className="chip"
                                >
                                    {text}
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                <ol aria-live="polite" className="grid gap-2">
                    {messages.map(({ id, body, isOwn, sentAt }, index) => {
                        const date = new Date(sentAt);
                        const isNewDay = index === 0 || new Date(messages[index - 1].sentAt).toDateString() !== date.toDateString();

                        return (
                            <li key={id} className="grid">
                                {isNewDay && <span className="my-4 justify-self-center rounded-full bg-surface-alt px-4 py-1 text-xs font-semibold">{isToday(date) ? 'Today' : day.format(date)}</span>}
                                <div className="bubble" data-own={isOwn || undefined}>
                                    <span className="sr-only">{isOwn ? 'You' : partner.firstName}: </span>
                                    <p className="break-words whitespace-pre-wrap">{body}</p>
                                    <time dateTime={sentAt} className="mt-1 block text-end text-xs opacity-75">
                                        {time.format(date)}
                                    </time>
                                </div>
                                {id === lastOwnId && id <= seenUntil && <span className="justify-self-end text-xs text-ink/70">Seen</span>}
                            </li>
                        );
                    })}
                </ol>
                <span ref={end} />
            </div>

            {!mayWrite && (
                <div className="border-t border-line p-3 sm:p-4">
                    <MembershipNote>Write first with a membership, and to as many mutual matches as you like.</MembershipNote>
                </div>
            )}
            {mayWrite && <form onSubmit={send} className="border-t border-line p-3 sm:p-4">
                {showsQuestions && (
                    <div id="questions-to-ask" className="mb-3 flex max-h-44 flex-wrap gap-2 overflow-y-auto">
                        {questionsToAsk.map((question) => (
                            <button key={question} type="button" onClick={() => ask(question)} className="chip text-start text-sm">
                                {question}
                            </button>
                        ))}
                    </div>
                )}
                <div className="flex items-end gap-3">
                    <textarea
                        ref={input}
                        rows={1}
                        maxLength={2000}
                        aria-label={`Message to ${partner.firstName}`}
                        placeholder="Write a message"
                        value={data.body}
                        onChange={(event) => setData('body', event.target.value)}
                        onKeyDown={(event) => event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing && send(event)}
                        className="control-input field-sizing-content max-h-40 grow resize-none"
                    />
                    <button disabled={processing || data.body.trim() === ''} aria-label="Send" className="btn-accent min-w-12 shrink-0 px-4 disabled:opacity-50">
                        <PaperAirplaneIcon className="size-5" aria-hidden="true" />
                        <span className="max-sm:hidden">Send</span>
                    </button>
                </div>
                <InputError message={errors.body} className="mt-2" />
                <div className="mt-2 flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
                    <p className="text-xs text-ink/70">Never send money or bank details. Meet with family or in a public place.</p>
                    <button
                        type="button"
                        onClick={() => setShowsQuestions(!showsQuestions)}
                        aria-expanded={showsQuestions}
                        aria-controls="questions-to-ask"
                        className="flex items-center gap-1.5 text-sm font-semibold text-primary"
                    >
                        <LightBulbIcon className="size-5 text-accent-dark" aria-hidden="true" />
                        <span className="link-underline">Questions to ask</span>
                    </button>
                </div>
            </form>}
        </section>
    );
}

export default function Index({ conversations, partner, chat, questionsToAsk, reportReasons, status }) {
    usePoll(5000, { only: ['chat', 'conversations', 'waiting'] });

    return (
        <AuthenticatedLayout>
            <Head title={partner ? `Messages with ${partner.firstName}` : 'Messages'} />

            <div className="mx-auto max-w-[96rem] p-3 lg:px-6 lg:py-5">
                {conversations.length === 0 ? (
                    <div className="panel grid min-h-[60vh] place-content-center justify-items-center text-center">
                        <Art icon={ChatBubbleLeftRightIcon} couple size="lg" />
                        <h1 className="mt-7 text-3xl font-semibold text-primary">No conversations yet</h1>
                        <p className="mt-2 max-w-md">A private conversation opens when interest is mutual. Until then nobody can write to you.</p>
                        <Link href={route('interests.index')} className="lift btn-primary mt-7">
                            Go to my interests
                        </Link>
                    </div>
                ) : (
                    <div className="chat-frame">
                        <ConversationList conversations={conversations} partner={partner} />
                        {partner ? (
                            <Chat key={partner.id} partner={partner} chat={chat} questionsToAsk={questionsToAsk} reportReasons={reportReasons} status={status} />
                        ) : (
                            <div className="grid place-content-center justify-items-center gap-5 bg-surface text-center max-lg:hidden">
                                <Art icon={ChatBubbleLeftRightIcon} couple size="lg" />
                                <p>Choose a conversation on the left.</p>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
