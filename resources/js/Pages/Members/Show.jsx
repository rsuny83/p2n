import FitBars from '@/Components/FitBars';
import InterestButton from '@/Components/InterestButton';
import MarriageAnswers from '@/Components/MarriageAnswers';
import Panel from '@/Components/Panel';
import ProfileFacts from '@/Components/ProfileFacts';
import ProfileHero from '@/Components/ProfileHero';
import SafetyMenu from '@/Components/SafetyMenu';
import SaveButton from '@/Components/SaveButton';
import ScoreRing from '@/Components/ScoreRing';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ArrowLeftIcon, CheckBadgeIcon } from '@heroicons/react/24/outline';
import { LockClosedIcon } from '@heroicons/react/24/solid';
import { Head, Link } from '@inertiajs/react';

const mutualText = (name, percent) => {
    if (percent >= 75) {
        return `You are also close to what ${name} looks for.`;
    }

    return percent >= 40 ? `You meet part of what ${name} looks for.` : `${name} is looking for someone a little different.`;
};

export default function Show({ member, answers, reasons, marriageAnswers, theirFit, reportReasons, status }) {
    const isLocked = member.photo && !member.photo.largeUrl;

    return (
        <AuthenticatedLayout>
            <Head title={member.firstName} />

            <div className="page-body">
                <Link href={`${route('members.index')}${sessionStorage.getItem('last-search') ?? ''}`} className="flex w-fit items-center gap-2 font-semibold text-primary">
                    <ArrowLeftIcon className="size-4" aria-hidden="true" />
                    <span className="link-underline">Back to the search</span>
                </Link>

                <div className="grid gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <ProfileHero name={member.firstName} age={member.age} gender={member.gender} line={`${member.occupation}, ${member.city}`} photos={member.photos}>
                        {member.isIdentityChecked && (
                            <p className="flex w-fit items-center gap-2 font-semibold text-accent-light">
                                <CheckBadgeIcon className="size-6" aria-hidden="true" />
                                Identity checked by our team
                            </p>
                        )}
                        <div className="flex items-center gap-5">
                            <ScoreRing score={member.score} size="lg" />
                            <div className="max-w-64">
                                <p className="font-display text-2xl font-semibold">Your match</p>
                                <p className="mt-1">{mutualText(member.firstName, theirFit)}</p>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <InterestButton key={member.interest} member={member} light />
                            <SaveButton member={member} />
                            <SafetyMenu member={member} reasons={reportReasons} isMutual={member.interest === 'mutual'} />
                        </div>
                        {isLocked && (
                            <p className="flex items-center gap-2.5 text-surface/90">
                                <LockClosedIcon className="size-5 shrink-0 text-accent-light" aria-hidden="true" />
                                {member.photoPrivacy === 'nobody' ? `${member.firstName} keeps photos private.` : 'Photos open once interest is mutual.'}
                            </p>
                        )}
                    </ProfileHero>

                    <Panel title="How you fit together">
                        <FitBars reasons={reasons} single />
                    </Panel>
                </div>

                <MarriageAnswers name={member.firstName} answers={marriageAnswers} />

                <ProfileFacts aboutTitle={`About ${member.firstName}`} aboutMe={member.aboutMe} lookingFor={member.lookingFor} answers={answers} />
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
