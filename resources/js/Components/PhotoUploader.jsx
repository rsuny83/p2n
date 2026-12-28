import InputError from '@/Components/InputError';
import ProfileArch from '@/Components/ProfileArch';
import { shrinkPhoto } from '@/shrinkPhoto';
import { CameraIcon, CheckIcon, StarIcon, TrashIcon } from '@heroicons/react/24/outline';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const rules = ['Only you in the picture', 'Recent, clear and without heavy filters', 'No phone numbers or social accounts'];

const statusLabels = { pending: 'In review', approved: 'Approved', rejected: 'Not accepted' };

export default function PhotoUploader({ photos, maximum }) {
    const { errors } = usePage().props;
    const [progress, setProgress] = useState(null);
    const [problem, setProblem] = useState(null);
    const [isDragging, setIsDragging] = useState(false);
    const spaces = maximum - photos.length;

    const send = (photo) =>
        new Promise((resolve) => {
            router.post(
                route('photos.store'),
                { photo },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    preserveState: true,
                    onProgress: (event) => setProgress(event.percentage),
                    onSuccess: () => resolve(true),
                    onError: () => resolve(false),
                    onFinish: () => resolve(false),
                },
            );
        });

    const upload = async (files) => {
        const chosen = [...files].slice(0, spaces);
        setProblem(files.length > spaces ? `There is room for ${spaces} more, so we took the first ${spaces}.` : null);

        for (const file of chosen) {
            setProgress(0);

            try {
                if (!(await send(await shrinkPhoto(file)))) {
                    break;
                }
            } catch {
                setProblem('We could not read that file. Please choose a JPG, PNG or WebP photo.');
                break;
            }
        }

        setProgress(null);
    };

    const change = (method, name, photo) => router[method](route(name, photo.id), ...(method === 'patch' ? [{}] : []), { preserveScroll: true, preserveState: true });

    return (
        <div>
            {photos.length > 0 && (
                <ul className="mb-6 grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3">
                    {photos.map((photo, index) => (
                        <li key={photo.id} className="rise">
                            <ProfileArch photoUrl={photo.url} className="aspect-[10/13] w-full" />
                            <div className="mt-2 flex items-center justify-between gap-2 text-sm">
                                <span>
                                    <strong className="block">{index === 0 ? 'Main photo' : `Photo ${index + 1}`}</strong>
                                    {statusLabels[photo.status]}
                                </span>
                                <span className="flex">
                                    {index > 0 && (
                                        <button type="button" onClick={() => change('patch', 'photos.main', photo)} aria-label={`Make photo ${index + 1} the main photo`} title="Make main photo" className="photo-action">
                                            <StarIcon className="size-5" />
                                        </button>
                                    )}
                                    <button type="button" onClick={() => change('delete', 'photos.destroy', photo)} aria-label={`Remove photo ${index + 1}`} title="Remove" className="photo-action">
                                        <TrashIcon className="size-5" />
                                    </button>
                                </span>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {spaces > 0 && (
                <label
                    className={`photo-drop ${isDragging ? 'border-primary bg-surface-alt' : ''}`}
                    onDragOver={(event) => {
                        event.preventDefault();
                        setIsDragging(true);
                    }}
                    onDragLeave={() => setIsDragging(false)}
                    onDrop={(event) => {
                        event.preventDefault();
                        setIsDragging(false);

                        if (progress === null) {
                            upload(event.dataTransfer.files);
                        }
                    }}
                >
                    <input
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        disabled={progress !== null}
                        className="sr-only"
                        onChange={(event) => {
                            upload([...event.target.files]);
                            event.target.value = '';
                        }}
                    />
                    <CameraIcon className="size-10 shrink-0 text-accent-dark [stroke-width:1.2]" aria-hidden="true" />
                    <span className="min-w-0 grow" role="status">
                        <strong className="block text-lg text-primary">
                            {progress === null ? (photos.length ? 'Add another photo' : 'Add your first photo') : 'Uploading…'}
                        </strong>
                        {progress === null ? (
                            `Tap to choose, or drop pictures here. ${photos.length} of ${maximum} added.`
                        ) : (
                            <progress className="path-progress mt-2" value={progress} max={100} aria-label="Upload progress" />
                        )}
                    </span>
                </label>
            )}

            <InputError id="photo-error" message={problem ?? errors.photo} className="mt-3" />

            <ul className="mt-4 grid gap-1.5 text-sm">
                {rules.map((rule) => (
                    <li key={rule} className="flex items-center gap-2">
                        <CheckIcon className="size-4 text-accent-dark" aria-hidden="true" /> {rule}
                    </li>
                ))}
            </ul>
        </div>
    );
}
