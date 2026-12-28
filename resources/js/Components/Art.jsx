import ProfileArch from '@/Components/ProfileArch';

/** A star of the lattice, as a small ornament. */
const Star = ({ className }) => (
    <svg viewBox="0 0 24 24" className={`absolute fill-accent ${className}`}>
        <path d="M12 0 15.5 8.5 24 12l-8.5 3.5L12 24l-3.5-8.5L0 12l8.5-3.5z" />
    </svg>
);

const sizes = { sm: 'h-28 w-56', lg: 'h-44 w-80' };

/**
 * The drawing of a page: arches from the logo with the icon of the page. With `couple` a bride and a groom stand in them.
 * Decoration only, so screen readers skip it.
 */
export default function Art({ icon: Icon, couple = false, size = 'sm', className = '' }) {
    return (
        <div className={`relative isolate shrink-0 ${sizes[size]} ${className}`} aria-hidden="true">
            <Star className="start-1 top-[12%] size-3 opacity-70" />
            <Star className="end-3 top-[4%] size-4" />
            <Star className="end-0 top-[38%] size-2 opacity-60" />
            {couple ? (
                <>
                    <ProfileArch gender="female" className="absolute start-[16%] bottom-0 h-[92%] w-[33%]" />
                    <ProfileArch gender="male" className="absolute end-[16%] bottom-0 h-[92%] w-[33%]" />
                    <span className="absolute bottom-[14%] left-1/2 grid size-[21%] min-h-11 min-w-11 -translate-x-1/2 place-items-center rounded-full bg-accent text-primary-deep ring-4 ring-surface">
                        <Icon className="size-1/2" />
                    </span>
                </>
            ) : (
                <>
                    <span className="arch absolute start-[13%] bottom-0 h-[62%] w-[27%] bg-accent/35" />
                    <span className="arch absolute end-[13%] bottom-0 h-[62%] w-[27%] bg-accent/35" />
                    <span className="arch absolute bottom-0 left-1/2 h-full w-[36%] -translate-x-1/2 bg-accent p-0.5">
                        <span className="arch relative grid size-full place-items-center bg-primary pt-[22%] text-accent-light">
                            <span className="lattice absolute inset-0 text-accent/25" />
                            <Icon className="relative size-1/2 stroke-1" />
                        </span>
                    </span>
                </>
            )}
        </div>
    );
}
