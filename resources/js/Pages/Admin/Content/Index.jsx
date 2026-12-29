import Art from '@/Components/Art';
import Checkbox from '@/Components/Checkbox';
import DangerButton from '@/Components/DangerButton';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileArch from '@/Components/ProfileArch';
import SecondaryButton from '@/Components/SecondaryButton';
import Sheet from '@/Components/Sheet';
import Toast from '@/Components/Toast';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookOpenIcon, ChatBubbleBottomCenterTextIcon, ChevronRightIcon, DocumentTextIcon, HeartIcon, MapPinIcon, PencilSquareIcon, PlusIcon, TrashIcon } from '@heroicons/react/24/outline';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const day = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

function StoryForm({ story, onDone }) {
    const { data, setData, post, processing, errors, progress } = useForm({
        couple: story?.couple ?? '',
        city: story?.city ?? '',
        story: story?.story ?? '',
        is_published: story?.is_published ?? false,
        has_permission: story?.is_published ?? false,
        photo: null,
        removes_photo: false,
    });

    const save = (event) => {
        event.preventDefault();
        post(story ? route('admin.stories.update', story.id) : route('admin.stories.store'), { forceFormData: true, preserveScroll: true, onSuccess: onDone });
    };

    const field = (name) => ({ id: name, value: data[name], error: errors[name], onChange: (event) => setData(name, event.target.value) });

    return (
        <form onSubmit={save} className="mt-5 grid gap-5 sm:grid-cols-2">
            <Field {...field('couple')} label="Names, as the couple wants them" placeholder="Aisha and Yusuf" icon={HeartIcon} maxLength={80} required />
            <Field {...field('city')} label="Town (optional)" placeholder="Newcastle" icon={MapPinIcon} maxLength={80} />
            <Field {...field('story')} label="Their story" icon={ChatBubbleBottomCenterTextIcon} multiline rows={6} maxLength={3000} required className="sm:col-span-2" />
            <div className="sm:col-span-2">
                <InputLabel htmlFor="photo" value="Photo (optional)" />
                <input id="photo" type="file" accept="image/png,image/jpeg,image/webp" onChange={(event) => setData('photo', event.target.files[0] ?? null)} className="control-file" />
                <InputError message={errors.photo} className="mt-2" />
                {story?.photoUrl && !data.photo && (
                    <label className="mt-2 flex items-center gap-2 text-sm">
                        <Checkbox checked={data.removes_photo} onChange={(event) => setData('removes_photo', event.target.checked)} />
                        Remove the current photo
                    </label>
                )}
            </div>
            <div className="grid gap-3 sm:col-span-2">
                <Toggle id="is_published" label="Show on the website" checked={data.is_published} onChange={(checked) => setData('is_published', checked)} />
                {data.is_published && (
                    <label className="flex items-start gap-3">
                        <Checkbox checked={data.has_permission} onChange={(event) => setData('has_permission', event.target.checked)} className="mt-1" />
                        <span>The couple agreed that we publish this text{(data.photo || story?.photoUrl) && ' and photo'}.</span>
                    </label>
                )}
                <InputError message={errors.has_permission} />
            </div>
            <PrimaryButton disabled={processing} className="justify-self-start">
                {progress ? `Uploading ${progress.percentage}%` : 'Save story'}
            </PrimaryButton>
        </form>
    );
}

export default function Index({ pages, stories, status }) {
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Pages and stories</h1>
                    <p>Your legal texts, and the couples who met here.</p>
                </>
            }
            art={<Art icon={BookOpenIcon} />}
        >
            <Head title="Pages and stories" />

            <div className="page-body">
                <ul className="grid gap-4 md:grid-cols-2">
                    {pages.map(({ slug, title, updatedAt, words }) => (
                        <li key={slug}>
                            <Link href={route('admin.content.edit', slug)} className="panel lift flex h-full items-center gap-4 hover:border-primary">
                                <span className="grid size-12 shrink-0 place-items-center rounded-control bg-surface-alt text-accent-dark">
                                    <DocumentTextIcon className="size-6" aria-hidden="true" />
                                </span>
                                <span className="min-w-0 grow">
                                    <strong className="block font-display text-lg text-primary">{title}</strong>
                                    <span className="text-sm">
                                        {updatedAt ? `Online, ${words} words, changed ${day.format(new Date(updatedAt))}` : 'Still empty. Visitors read “This page is being prepared”.'}
                                    </span>
                                </span>
                                <ChevronRightIcon className="size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                            </Link>
                        </li>
                    ))}
                </ul>

                <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <h2 className="font-display text-2xl font-semibold text-primary">Success stories</h2>
                    <button type="button" onClick={() => setEditing({})} className="lift btn-accent">
                        <PlusIcon className="size-5" aria-hidden="true" />
                        Add a story
                    </button>
                </div>
                {stories.length === 0 && (
                    <EmptyState icon={HeartIcon} title="No stories yet">
                        When a couple tells you about their nikah and agrees, add their story here.
                    </EmptyState>
                )}
                <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {stories.map((story) => (
                        <li key={story.id} className="panel flex gap-4">
                            <ProfileArch photoUrl={story.photoUrl} initial={story.couple.charAt(0)} className="h-28 w-22 shrink-0" />
                            <div className="flex min-w-0 grow flex-col">
                                <h3 className="text-lg leading-snug font-semibold break-words text-primary">{story.couple}</h3>
                                {story.city && <p className="text-sm">{story.city}</p>}
                                <p className="mt-1 line-clamp-2 text-sm text-ink/70">{story.story}</p>
                                <div className="mt-auto flex items-center gap-2 pt-2">
                                    <span className="tag me-auto">{story.is_published ? 'On the website' : 'Draft'}</span>
                                    <button type="button" onClick={() => setEditing(story)} aria-label={`Edit ${story.couple}`} title="Edit" className="bar-button">
                                        <PencilSquareIcon className="size-5" aria-hidden="true" />
                                    </button>
                                    <button type="button" onClick={() => setDeleting(story)} aria-label={`Delete ${story.couple}`} title="Delete" className="bar-button text-danger">
                                        <TrashIcon className="size-5" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>

            <Sheet open={editing !== null} onClose={() => setEditing(null)} icon={HeartIcon} title={editing?.id ? 'Edit story' : 'Add a story'}>
                <StoryForm story={editing?.id ? editing : null} onDone={() => setEditing(null)} />
            </Sheet>
            <Sheet open={deleting !== null} onClose={() => setDeleting(null)} icon={TrashIcon} title={`Delete the story of ${deleting?.couple ?? 'this couple'}?`}>
                <p className="mt-3">The text and the photo are deleted for good. To only hide the story, switch it off in “Edit”.</p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <DangerButton onClick={() => router.delete(route('admin.stories.destroy', deleting.id), { preserveScroll: true, onSuccess: () => setDeleting(null) })}>Delete</DangerButton>
                    <SecondaryButton onClick={() => setDeleting(null)}>Keep it</SecondaryButton>
                </div>
            </Sheet>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
