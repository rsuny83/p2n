import Art from '@/Components/Art';
import ChoiceField from '@/Components/ChoiceField';
import InputError from '@/Components/InputError';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { shrinkPhoto } from '@/shrinkPhoto';
import { CameraIcon, CheckBadgeIcon, ClockIcon, EyeSlashIcon, FingerPrintIcon, LockClosedIcon, ShieldCheckIcon, TrashIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const kindHints = {
    photo_id: 'Passport, driving licence or another card with your photo.',
    selfie: 'You hold a paper with a code that belongs to you.',
};

const promises = [
    [EyeSlashIcon, 'Other members never see it.', 'They only see that our team has checked you.'],
    [LockClosedIcon, 'It is stored encrypted.', 'Only the team that reviews profiles can open it.'],
    [TrashIcon, 'We delete it straight away.', 'As soon as our team has decided, the picture is gone.'],
];

function Send({ kinds, code, isAgain }) {
    const { data, setData, post, processing, progress, errors, clearErrors } = useForm({ kind: '', picture: null });
    const [preview, setPreview] = useState(null);
    const [problem, setProblem] = useState(null);

    useEffect(() => () => preview && URL.revokeObjectURL(preview), [preview]);

    const choose = async (file) => {
        if (!file) {
            return;
        }

        setProblem(null);
        clearErrors('picture');

        try {
            const picture = await shrinkPhoto(file);
            setData('picture', picture);
            setPreview(URL.createObjectURL(picture));
        } catch {
            setProblem('We could not read that file. Please choose a JPG, PNG or WebP picture.');
        }
    };

    const send = (event) => {
        event.preventDefault();
        post(route('identity-check.store'), { forceFormData: true, preserveScroll: true });
    };

    const isSelfie = data.kind === 'selfie';

    return (
        <Panel title={isAgain ? 'Send a new picture' : 'Choose one of the two'}>
            <form onSubmit={send} className="grid gap-6">
                <ChoiceField
                    name="kind"
                    label="How would you like to show it?"
                    options={kinds}
                    optionHints={kindHints}
                    value={data.kind}
                    onChange={(kind) => {
                        setData({ kind, picture: null });
                        setPreview(null);
                        clearErrors();
                    }}
                    error={errors.kind}
                />
                {data.kind && (
                    <div className="rise grid gap-5">
                        {isSelfie ? (
                            <div className="flex items-center gap-5 rounded-control bg-surface-alt p-4">
                                <strong className="rounded-control border-2 border-dashed border-accent bg-panel px-4 py-2 font-display text-3xl tracking-widest text-primary">{code}</strong>
                                <p>Write this code on a paper. Hold it beside your face, so that both are easy to see.</p>
                            </div>
                        ) : (
                            <p className="rounded-control bg-surface-alt p-4">
                                Your photo, name and date of birth must be easy to read. Please cover the document number and your address: we do not need them.
                            </p>
                        )}
                        <label className="photo-drop">
                            <input
                                key={data.kind}
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                capture={isSelfie ? 'user' : undefined}
                                disabled={processing}
                                className="sr-only"
                                aria-describedby="picture-error"
                                onChange={(event) => choose(event.target.files[0])}
                            />
                            {preview ? (
                                <img src={preview} alt="The picture you chose" className="max-h-56 max-w-1/2 rounded-control object-contain" />
                            ) : (
                                <CameraIcon className="size-10 shrink-0 text-accent-dark [stroke-width:1.2]" aria-hidden="true" />
                            )}
                            <span className="min-w-0 grow" role="status">
                                <strong className="block text-lg text-primary">{preview ? 'Choose another one' : isSelfie ? 'Take the selfie' : 'Add a photo of it'}</strong>
                                {progress ? <progress className="path-progress mt-2" value={progress.percentage} max={100} aria-label="Upload progress" /> : 'Tap to choose a picture.'}
                            </span>
                        </label>
                        <InputError id="picture-error" message={problem ?? errors.picture} />
                        <PrimaryButton disabled={processing || !data.picture}>Send to our team</PrimaryButton>
                    </div>
                )}
            </form>
        </Panel>
    );
}

export default function IdentityCheck({ check, kinds, code, status }) {
    const [isReplacing, setIsReplacing] = useState(false);
    const state = isReplacing ? null : check?.status;

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Show that it is you</h1>
                    <p>Everybody here is a real person. Our team checks that once for each member.</p>
                </>
            }
            art={<Art icon={FingerPrintIcon} couple />}
        >
            <Head title="Identity check" />

            <div className="page-body">
                <div className="page-columns items-start">
                    <div className="grid gap-4">
                        {state === 'rejected' && (
                            <div role="alert" className="rounded-control border border-danger/25 bg-danger/5 p-4">
                                <strong className="block">We could not use your last picture</strong>
                                {check.note}
                            </div>
                        )}
                        {state === 'waiting' && (
                            <Panel>
                                <ClockIcon className="size-10 text-accent-dark [stroke-width:1.2]" aria-hidden="true" />
                                <h2 className="mt-3 text-xl font-semibold text-primary">We have your picture</h2>
                                <p className="mt-2">Our team looks at it together with your profile. You get an email after that.</p>
                                <div className="mt-5 flex flex-wrap items-center gap-5">
                                    <Link href={route('dashboard')} className="btn-primary">
                                        To my dashboard
                                    </Link>
                                    <button type="button" onClick={() => setIsReplacing(true)} className="link-underline text-primary">
                                        Send a different picture
                                    </button>
                                </div>
                            </Panel>
                        )}
                        {state === 'accepted' && (
                            <Panel>
                                <CheckBadgeIcon className="size-10 text-primary [stroke-width:1.2]" aria-hidden="true" />
                                <h2 className="mt-3 text-xl font-semibold text-primary">You are checked, masha’Allah</h2>
                                <p className="mt-2">Other members see this on your profile. Your picture is deleted.</p>
                            </Panel>
                        )}
                        {(state === 'rejected' || !state) && <Send key={check?.status} kinds={kinds} code={code} isAgain={Boolean(check)} />}
                    </div>
                    <Panel title="What happens to your picture">
                        <ul className="grid gap-5">
                            {promises.map(([Icon, title, text]) => (
                                <li key={title} className="flex gap-4">
                                    <Icon className="size-7 shrink-0 text-accent-dark [stroke-width:1.3]" aria-hidden="true" />
                                    <span>
                                        <strong className="block">{title}</strong>
                                        {text}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-6 flex gap-3 rounded-control bg-surface p-4 text-sm">
                            <ShieldCheckIcon className="size-5 shrink-0 text-accent-dark" aria-hidden="true" />
                            We never ask for bank cards, passwords or money. If somebody does that in our name, please tell us.
                        </p>
                    </Panel>
                </div>
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
