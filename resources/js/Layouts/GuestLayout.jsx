import ApplicationLogo from '@/Components/ApplicationLogo';
import ProfilePreview from '@/Components/ProfilePreview';
import { CheckIcon } from '@heroicons/react/24/solid';
import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

/** Pass `steps` (key => label) and `step` to show the member's path beside the form, and `preview` for the live card. */
export default function GuestLayout({ title, intro, steps, step, preview, children }) {
    const { brand } = usePage().props;
    const heading = useRef(null);
    const shownStep = useRef(step);
    const keys = Object.keys(steps ?? {});
    const position = keys.indexOf(step);

    useEffect(() => {
        if (shownStep.current !== step) {
            shownStep.current = step;
            window.scrollTo(0, 0);
            heading.current?.focus();
        }
    }, [step]);

    return (
        <div className="grid min-h-screen bg-surface text-ink lg:grid-cols-[1fr_1.6fr]">
            <aside className="relative isolate hidden flex-col justify-between border-e-4 border-accent bg-primary-dark p-12 text-surface lg:sticky lg:top-0 lg:flex lg:h-screen lg:gap-8 lg:overflow-y-auto">
                <span className="lattice absolute inset-0 -z-10 text-accent/12" />
                <a href="/" className="font-display text-2xl font-semibold">
                    {brand.name}
                </a>
                <div>
                    <p className="max-w-md font-display text-4xl leading-tight font-semibold xl:text-5xl">
                        {steps ? 'Your path to nikah' : brand.tagline}
                    </p>
                    {steps ? (
                        <ol className="mt-10 grid">
                            {keys.map((key, index) => (
                                <li
                                    key={key}
                                    aria-current={key === step ? 'step' : undefined}
                                    className="path-step"
                                    data-done={index < position || undefined}
                                >
                                    <span className="path-marker">
                                        {index < position ? <CheckIcon className="size-4" /> : <span>{index + 1}</span>}
                                    </span>
                                    {steps[key]}
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <ul className="mt-8 grid gap-3 text-surface/85">
                            <li>Your photos stay under your control.</li>
                            <li>Messages open only when interest is mutual.</li>
                            <li>Every new profile is reviewed.</li>
                        </ul>
                    )}
                </div>
                {preview ? (
                    <ProfilePreview {...preview} />
                ) : (
                    <a href="/privacy" className="text-sm underline">
                        Privacy
                    </a>
                )}
            </aside>

            <main className="flex flex-col items-center justify-center px-5 py-10">
                <a href="/">
                    <ApplicationLogo className="h-20 w-auto" />
                </a>
                {steps && (
                    <div className="mt-6 w-full max-w-2xl lg:hidden">
                        <p className="text-sm font-semibold">
                            Step {position + 1} of {keys.length}: {steps[step]}
                        </p>
                        <progress className="path-progress mt-2" value={position + 1} max={keys.length} aria-hidden="true" />
                    </div>
                )}
                <div
                    key={step}
                    className={`rise mt-6 w-full ${steps ? 'max-w-2xl' : 'max-w-md'} rounded-card border-t-4 border-accent bg-panel p-6 shadow-lg shadow-primary-deep/8 sm:p-9`}
                >
                    <h1 ref={heading} tabIndex={-1} className="text-3xl font-semibold text-primary outline-none sm:text-4xl">
                        {title}
                    </h1>
                    {intro && <p className="mt-2">{intro}</p>}
                    <div className="mt-7">{children}</div>
                </div>
            </main>
        </div>
    );
}
