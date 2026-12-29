import ChoiceField from '@/Components/ChoiceField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ChatBubbleBottomCenterTextIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';

const decisions = { approved: 'Approve', rejected: 'Ask for a change' };

const photoDecisions = { approved: 'Accept', rejected: 'Refuse' };

const identityDecisions = { accepted: 'It is them', rejected: 'Ask for a new one' };

const commonReasons = [
    'The picture for your identity check is not clear. Please take it again.',
    'Please write a little more about yourself.',
    'Please use a clear and recent photo of only yourself.',
    'Please remove contact details from your profile.',
    'Some answers do not match each other. Please check them.',
];

function Identity({ identity, value, onChange, error }) {
    const { isNeeded, status, kind, code, pictureUrl, note, decidedAt } = identity;

    if (!status && !isNeeded) {
        return null;
    }

    return (
        <Panel title="Identity check">
            {!status && <p>This member has not sent anything yet, so you cannot approve the profile. The dashboard reminds them.</p>}
            {status === 'accepted' && <p>{kind} accepted {decidedAt}. The picture is deleted.</p>}
            {status === 'rejected' && (
                <p>
                    You asked for a new picture {decidedAt}: {note}
                </p>
            )}
            {status === 'waiting' && (
                <div className="grid gap-5 sm:grid-cols-2">
                    {pictureUrl ? (
                        <a href={pictureUrl} target="_blank" rel="noopener" aria-label="Open the picture in full size">
                            <img src={pictureUrl} alt={`${kind} of this member`} className="max-h-80 w-full rounded-control border border-line bg-surface object-contain" />
                        </a>
                    ) : (
                        <p>The picture is missing. Please ask for a new one.</p>
                    )}
                    <div className="grid content-start gap-4">
                        <p>
                            <strong className="block">{kind}</strong>
                            {code ? `The paper must show the code ${code}. Compare the face with the profile photos.` : 'Compare the name, the age and the face with the profile.'}
                        </p>
                        <ChoiceField name="identity" label="Is this the same person?" options={identityDecisions} columns={1} value={value} onChange={onChange} error={error} />
                        <p className="text-sm text-ink/70">The picture is deleted when you save.</p>
                    </div>
                </div>
            )}
        </Panel>
    );
}

export default function Show({ profile, identity, answers, photos }) {
    const { data, setData, put, processing, errors } = useForm({
        version: profile.version,
        decision: '',
        identity: '',
        photos: {},
        reason: '',
    });

    const needsReason = data.decision === 'rejected' || data.identity === 'rejected' || Object.values(data.photos).includes('rejected');

    const submit = (event) => {
        event.preventDefault();
        put(route('admin.reviews.update', profile.id), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link href={route('admin.reviews.index')} className="link-underline text-sm text-primary">
                        All reviews
                    </Link>
                    <h1>{profile.name}</h1>
                    <p className="mt-1">
                        {profile.age} years, {profile.city}. Email {profile.emailVerified ? 'confirmed' : 'not confirmed yet'}. Sent {profile.submittedAt}.
                        {profile.joinedThrough && ` Joined through ${profile.joinedThrough}.`}
                        {profile.joinedOnPaper && ' Joined on paper, typed in by the team.'}
                    </p>
                </>
            }
        >
            <Head title={`Review: ${profile.name}`} />

            <form onSubmit={submit} className="page-body items-start lg:grid-cols-[1.5fr_1fr]">
                <div className="grid gap-4">
                    {identity && <Identity identity={identity} value={data.identity} onChange={(decision) => setData('identity', decision)} error={errors.identity} />}
                    <Panel title="Photos">
                        {photos.length === 0 ? (
                            <p>This member has no photos.</p>
                        ) : (
                            <ul className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                {photos.map((photo, index) => (
                                    <li key={photo.id}>
                                        <a href={photo.largeUrl} target="_blank" rel="noopener" aria-label={`Open photo ${index + 1} in full size`}>
                                            <ProfileArch photoUrl={photo.url} className="mx-auto aspect-[10/13] w-full max-w-44" />
                                        </a>
                                        <div className="mt-4">
                                            <ChoiceField
                                                name={`photo-${photo.id}`}
                                                label={`Photo ${index + 1}${photo.status === 'pending' ? ', new' : photo.status === 'approved' ? ', accepted' : ', refused'}`}
                                                options={photoDecisions}
                                                value={data.photos[photo.id] ?? (photo.status === 'pending' ? '' : photo.status)}
                                                onChange={(decision) => setData('photos', { ...data.photos, [photo.id]: decision })}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <InputError message={errors.photos} className="mt-3" />
                    </Panel>

                    <Panel title="In their own words">
                        <div className="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                            <div>
                                <h3 className="text-lg font-semibold">About me</h3>
                                <p className="mt-2 leading-relaxed break-words whitespace-pre-line">{profile.aboutMe}</p>
                            </div>
                            <div>
                                <h3 className="text-lg font-semibold">Looking for</h3>
                                <p className="mt-2 leading-relaxed break-words whitespace-pre-line">{profile.lookingFor}</p>
                            </div>
                        </div>
                    </Panel>

                    <Panel title="Answers">
                        <dl className="grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                            {Object.entries(answers).map(([question, answer]) => (
                                <div key={question} className="border-t border-ink/10 py-2.5">
                                    <dt className="text-sm text-ink/70">{question}</dt>
                                    <dd className="font-semibold break-words">{answer}</dd>
                                </div>
                            ))}
                        </dl>
                    </Panel>
                </div>

                {profile.status === 'suspended' ? (
                    <section className="panel gap-4 lg:sticky lg:top-24">
                        <h2 className="text-2xl font-semibold text-primary">This account is suspended</h2>
                        <p>Reason: {profile.suspensionReason}. You can decide about the profile after the account is open again.</p>
                        <Link href={route('admin.members.index', { show: 'suspended' })} className="link-underline justify-self-start text-primary">
                            Suspended members
                        </Link>
                    </section>
                ) : (
                <section className={'panel gap-6 lg:sticky lg:top-24'}>
                    <h2 className="text-2xl font-semibold text-primary">Your decision</h2>
                    {profile.status !== 'pending' && (
                        <p>This profile is {profile.status === 'approved' ? 'approved' : 'waiting for a change by the member'}. You can still decide differently.</p>
                    )}
                    {profile.rejectionReason && <p className="rounded-control bg-surface p-4">Earlier note: {profile.rejectionReason}</p>}
                    <ChoiceField
                        name="decision"
                        label="Profile"
                        options={decisions}
                        columns={1}
                        value={data.decision}
                        onChange={(decision) => setData('decision', decision)}
                        error={errors.decision}
                    />
                    {needsReason && (
                        <div className="rise">
                            <Field
                                id="reason"
                                label="What should the member change?"
                                hint="The member reads this in an email and on their dashboard."
                                icon={ChatBubbleBottomCenterTextIcon}
                                multiline
                                rows={4}
                                maxLength={500}
                                value={data.reason}
                                onChange={(event) => setData('reason', event.target.value)}
                                error={errors.reason}
                            />
                            <div className="mt-3 grid gap-2">
                                {commonReasons.map((reason) => (
                                    <button
                                        key={reason}
                                        type="button"
                                        onClick={() => setData('reason', `${data.reason} ${reason}`.trim().slice(0, 500))}
                                        className="rounded-control border border-ink/15 px-3 py-2 text-start text-sm transition hover:border-primary hover:bg-surface-alt"
                                    >
                                        {reason}
                                    </button>
                                ))}
                            </div>
                        </div>
                    )}
                    {identity?.status !== 'waiting' && <InputError message={errors.identity} />}
                    <PrimaryButton disabled={processing}>Save and tell the member</PrimaryButton>
                </section>
                )}
            </form>
        </AuthenticatedLayout>
    );
}
