import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import ProfileFacts from '@/Components/ProfileFacts';
import ProfileHero from '@/Components/ProfileHero';
import ScoreRing from '@/Components/ScoreRing';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PencilSquareIcon } from '@heroicons/react/24/outline';
import { Head, Link } from '@inertiajs/react';

const stateTexts = {
    pending: 'Our team is reading it. Other members do not see it yet.',
    rejected: 'Our team asked for a change. Other members do not see it yet.',
    approved: 'Approved. Other members can find you.',
};

const photoStates = { pending: 'With our team', approved: 'Accepted', rejected: 'Not accepted' };

export default function Show({ profile, photos, answers, strength, status }) {
    return (
        <AuthenticatedLayout>
            <Head title="My profile" />

            <div className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}

                {profile.rejectionReason && (
                    <p className="notice">
                        <strong className="block">Note from our team</strong>
                        {profile.rejectionReason}
                    </p>
                )}

                <div className="grid gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <ProfileHero name={profile.firstName} age={profile.age} gender={profile.gender} line={`${profile.occupation}, ${profile.city}`} photos={photos}>
                        <div className="flex items-center gap-5">
                            <ScoreRing score={strength.percent} size="lg" />
                            <div className="max-w-64">
                                <p className="font-display text-2xl font-semibold">Profile complete</p>
                                <p className="mt-1">
                                    {profile.status === 'approved' && !profile.isVisible ? 'Hidden by you. Nobody finds you at the moment.' : stateTexts[profile.status]}
                                </p>
                            </div>
                        </div>
                        <Link href={route('my-profile.edit')} className="lift btn-accent w-fit">
                            <PencilSquareIcon className="size-5" aria-hidden="true" />
                            Edit my profile
                        </Link>
                    </ProfileHero>

                    <Panel
                        title="Photos"
                        action={
                            <Link href={`${route('my-profile.edit')}#photos`} className="link-underline text-primary">
                                Change
                            </Link>
                        }
                    >
                        {photos.length > 0 ? (
                            <ul className="flex flex-wrap gap-6">
                                {photos.map((photo) => (
                                    <li key={photo.id} className="w-28 text-center text-sm">
                                        <ProfileArch photoUrl={photo.url} className="mb-2 h-36 w-28" />
                                        {photoStates[photo.status]}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p>You have not added a photo yet.</p>
                        )}
                        <p className="mt-auto border-t border-line pt-3">
                            Who may see them: <strong>{profile.photoPrivacy}</strong>
                        </p>
                    </Panel>
                </div>

                <ProfileFacts
                    aboutMe={profile.aboutMe}
                    lookingFor={profile.lookingFor}
                    answers={answers}
                    note={answers['Status in the UK'] && 'Only our team sees your status in the UK. Other members do not.'}
                />
            </div>
        </AuthenticatedLayout>
    );
}
