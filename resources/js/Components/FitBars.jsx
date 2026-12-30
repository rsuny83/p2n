import {
    AcademicCapIcon,
    BookOpenIcon,
    CakeIcon,
    ChatBubbleLeftRightIcon,
    GlobeAltIcon,
    HeartIcon,
    HomeModernIcon,
    MapPinIcon,
    UserGroupIcon,
} from '@heroicons/react/24/outline';

export const factorIcons = {
    age: CakeIcon,
    location: MapPinIcon,
    marital_status: HeartIcon,
    ethnicity: GlobeAltIcon,
    education: AcademicCapIcon,
    religious_practice: BookOpenIcon,
    children: UserGroupIcon,
    relocate: HomeModernIcon,
    marriage_plans: ChatBubbleLeftRightIcon,
};

const verdict = (percent) => (percent >= 75 ? 'Fits well' : percent >= 40 ? 'Fits partly' : 'Different');

/** Why two people match: one bar for each factor of the score. */
export default function FitBars({ reasons, single = false, className = '' }) {
    return (
        <ul className={`grid gap-x-8 ${single ? 'gap-y-3' : 'gap-y-5 sm:grid-cols-2'} ${className}`}>
            {reasons.map(({ factor, label, answer, percent }) => {
                const Icon = factorIcons[factor];

                return (
                    <li key={factor} className="grid min-w-0 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3">
                        <Icon className="row-span-2 size-6 text-accent-dark" aria-hidden="true" />
                        <p className="flex items-baseline justify-between gap-3">
                            <span className="min-w-0 truncate font-semibold">
                                <span className="sr-only">{label}: </span>
                                {answer}
                            </span>
                            <span className="shrink-0 text-sm text-ink/70">{verdict(percent)}</span>
                        </p>
                        <span className="fit-bar" style={{ '--fit': percent }} aria-hidden="true" />
                    </li>
                );
            })}
        </ul>
    );
}
