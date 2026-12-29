import ProfileArch from '@/Components/ProfileArch';
import { ArrowLeftIcon, ArrowRightIcon } from '@heroicons/react/24/outline';
import { useState } from 'react';

/** People one at a time, with arrows and small portraits to jump to. Whoever leaves the list makes room for the next one. */
export default function Deck({ title, people, thumb, footer, children }) {
    const [position, setPosition] = useState(0);
    const index = Math.min(position, people.length - 1);
    const person = people[index];
    const move = (step) => setPosition((index + step + people.length) % people.length);

    const arrow = (label, Icon, step) => (
        <button type="button" onClick={() => move(step)} aria-label={label} className="grid size-11 place-items-center rounded-full border border-ink/15 text-primary transition hover:border-primary hover:bg-primary hover:text-surface active:scale-90">
            <Icon className="size-5" aria-hidden="true" />
        </button>
    );

    return (
        <section className="panel grow" aria-labelledby="deck-title">
            <div className="flex items-center justify-between gap-4">
                <h2 id="deck-title" className="text-xl font-semibold text-primary">
                    {title}
                </h2>
                {people.length > 1 && (
                    <div className="flex items-center gap-2">
                        {arrow('Previous person', ArrowLeftIcon, -1)}
                        <span className="min-w-12 text-center text-sm font-semibold">
                            {index + 1} of {people.length}
                        </span>
                        {arrow('Next person', ArrowRightIcon, 1)}
                    </div>
                )}
            </div>

            <div key={person.id} aria-live="polite" className="deck-card mt-2 mb-4 grid grow items-center gap-x-8 gap-y-5 sm:grid-cols-[minmax(11rem,16rem)_1fr]">
                {children(person)}
            </div>

            {people.length > 1 && (
                <ul className="flex items-end justify-center gap-3 overflow-x-auto border-t border-line pt-4">
                    {people.map((other, place) => {
                        const { name, photoUrl } = thumb(other);

                        return (
                            <li key={other.id}>
                                <button type="button" onClick={() => setPosition(place)} aria-label={`Show ${name}`} aria-pressed={place === index} className="deck-thumb">
                                    <ProfileArch gender={other.gender} photoUrl={photoUrl} className="h-14 w-11" />
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}
            {footer}
        </section>
    );
}
