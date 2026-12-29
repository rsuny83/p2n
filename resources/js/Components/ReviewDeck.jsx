import Deck from '@/Components/Deck';
import ProfileArch from '@/Components/ProfileArch';
import { CheckIcon } from '@heroicons/react/24/outline';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

const photoCount = (photos) => (photos.length === 1 ? 'photo' : `${photos.length} photos`);

const approveLabel = ({ isNew, newPhotos }) => {
    if (!isNew) {
        return `Accept ${photoCount(newPhotos)}`;
    }

    return newPhotos.length > 0 ? `Approve with ${photoCount(newPhotos)}` : 'Approve';
};

/** The profiles that wait for the team, longest first. Only an identity check has to be opened on its own page. */
export default function ReviewDeck({ profiles }) {
    const [isSaving, setIsSaving] = useState(false);

    const approve = ({ id, version, isNew, newPhotos }) =>
        router.put(
            route('admin.reviews.update', id),
            { version, decision: isNew ? 'approved' : null, photos: Object.fromEntries(newPhotos.map((photo) => [photo.id, 'approved'])), stays: true },
            { preserveScroll: true, preserveState: true, onStart: () => setIsSaving(true), onFinish: () => setIsSaving(false) },
        );

    return (
        <Deck title="Waiting for you" people={profiles} thumb={({ name, photoUrl }) => ({ name, photoUrl })}>
            {(profile) => (
                <>
                    <Link href={route('admin.reviews.show', profile.id)} aria-label={`Open ${profile.name}’s profile`} className="group relative mx-auto block w-full max-w-52 sm:max-w-none">
                        <ProfileArch gender={profile.gender} photoUrl={profile.photoUrl} className="aspect-[10/13] w-full transition duration-300 group-hover:-translate-y-1" />
                    </Link>
                    <div className="min-w-0">
                        <p className="text-sm text-ink/70">Sent {profile.submittedAt}</p>
                        <h3 className="text-3xl font-semibold break-words text-primary">
                            {profile.name}, {profile.age}
                        </h3>
                        <p className="mt-1">
                            {profile.occupation}, {profile.city}
                        </p>
                        {profile.tasks.length > 0 && (
                            <ul className="mt-3 flex flex-wrap gap-2" aria-label="To check">
                                {profile.tasks.map((task) => (
                                    <li key={task} className="tag">
                                        {task}
                                    </li>
                                ))}
                            </ul>
                        )}
                        {profile.newPhotos.length > 0 && (
                            <ul className="mt-4 flex flex-wrap gap-3">
                                {profile.newPhotos.map((photo, index) => (
                                    <li key={photo.id}>
                                        <a href={photo.largeUrl} target="_blank" rel="noopener" aria-label={`Open new photo ${index + 1} in full size`} title="Open in full size">
                                            <img src={photo.url} alt="" className="h-24 w-18.5 rounded-control border border-line object-cover transition hover:-translate-y-0.5" />
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <dl className="mt-4 grid gap-3">
                            {[
                                ['About', profile.aboutMe],
                                ['Looking for', profile.lookingFor],
                            ].map(([label, text]) => (
                                <div key={label}>
                                    <dt className="text-sm font-semibold text-primary">{label}</dt>
                                    <dd className="line-clamp-3 text-sm leading-relaxed break-words">{text}</dd>
                                </div>
                            ))}
                        </dl>
                        <div className="mt-5 flex flex-wrap items-center gap-x-5 gap-y-3">
                            {profile.mayApprove ? (
                                <>
                                    <button type="button" onClick={() => approve(profile)} disabled={isSaving} className="lift btn-primary">
                                        <CheckIcon className="size-5" aria-hidden="true" />
                                        {approveLabel(profile)}
                                    </button>
                                    <Link href={route('admin.reviews.show', profile.id)} className="link-underline text-primary">
                                        Read everything
                                    </Link>
                                </>
                            ) : (
                                <Link href={route('admin.reviews.show', profile.id)} className="lift btn-primary">
                                    Open and decide
                                </Link>
                            )}
                        </div>
                    </div>
                </>
            )}
        </Deck>
    );
}
