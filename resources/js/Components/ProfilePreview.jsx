import ProfileArch from '@/Components/ProfileArch';

/** Fills in while the member answers. */
export default function ProfilePreview({ name, gender, photoUrl, age, city, occupation }) {
    const facts = [age && `${age} years`, city, occupation].filter(Boolean);

    return (
        <div className="flex items-end gap-5 border-b-2 border-accent">
            <ProfileArch gender={gender} photoUrl={photoUrl} className="h-32 w-25 shrink-0" />
            <div className="min-w-0 pb-4">
                <p className="text-sm text-surface/75">Your profile so far</p>
                <p className="truncate font-display text-2xl font-semibold">{name || 'Your name'}</p>
                <p className="mt-1 text-surface/85">
                    {facts.length ? facts.map((fact) => (
                        <span key={fact} className="rise inline-block not-last:after:mx-2 not-last:after:text-accent not-last:after:content-['◆'] not-last:after:text-xs">
                            {fact}
                        </span>
                    )) : 'It takes shape as you answer.'}
                </p>
            </div>
        </div>
    );
}
