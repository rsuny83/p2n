import ProfileArch from '@/Components/ProfileArch';
import { useState } from 'react';

/** The top of a profile: the photo in the arch, name and place, and whatever belongs beside them. */
export default function ProfileHero({ name, age, gender, line, photos, children }) {
    const [shown, setShown] = useState(0);

    return (
        <section className="relative isolate grid overflow-hidden rounded-card bg-primary text-surface md:grid-cols-[auto_1fr]">
            <span className="lattice absolute inset-0 -z-10 text-accent/12" aria-hidden="true" />
            <div className="px-5 pt-6 md:self-end md:ps-7">
                <ProfileArch gender={gender} photoUrl={photos[shown]?.url} className="mx-auto h-84 w-65" />
            </div>
            <div className="flex flex-col justify-center gap-5 p-5 sm:p-7">
                <div>
                    <h1 className="text-4xl font-semibold sm:text-5xl">
                        {name}, {age}
                    </h1>
                    <p className="mt-2 text-lg text-surface/90">{line}</p>
                </div>
                {photos.length > 1 && (
                    <div role="group" aria-label="Photos" className="flex gap-3">
                        {photos.map(({ url }, index) => (
                            <button
                                key={url}
                                type="button"
                                aria-label={`Photo ${index + 1}`}
                                aria-pressed={index === shown}
                                onClick={() => setShown(index)}
                                className="opacity-60 transition hover:opacity-100 aria-pressed:opacity-100"
                            >
                                <ProfileArch photoUrl={url} className="h-17 w-13" />
                            </button>
                        ))}
                    </div>
                )}
                {children}
            </div>
        </section>
    );
}
