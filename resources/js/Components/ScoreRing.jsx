const sizes = { fit: 'size-11 text-xs @min-[13rem]:size-14 @min-[13rem]:text-base', sm: 'size-14 text-base', md: 'size-20 text-2xl', lg: 'size-32 text-4xl' };

/** A percentage inside a gold ring that fills up when it appears. */
export default function ScoreRing({ score, size = 'sm', className = 'relative' }) {
    return (
        <span className={`grid shrink-0 place-items-center rounded-full bg-primary-deep font-display font-semibold text-surface ${sizes[size]} ${className}`}>
            <span key={score} className="score-ring score-ring-fill absolute inset-1 rounded-full" style={{ '--score': score }} aria-hidden="true" />
            <span>
                {score}
                <span className="text-[0.6em]">%</span>
            </span>
        </span>
    );
}
