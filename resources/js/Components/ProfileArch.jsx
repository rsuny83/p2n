/** A faceless portrait in the logo's arch. The drawings live in resources/views/app.blade.php. */
export default function ProfileArch({ gender, photoUrl, initial, className = '' }) {
    return (
        <span className={`arch block bg-accent p-0.5 ${className}`} aria-hidden="true">
            <span className="arch block size-full overflow-hidden bg-surface-alt">
                {photoUrl ? (
                    <img key={photoUrl} src={photoUrl} alt="" className="rise size-full object-cover" />
                ) : !gender ? (
                    <span className="grid size-full place-items-center pt-4 font-display text-5xl font-semibold text-primary">{initial?.toUpperCase()}</span>
                ) : (
                    <svg key={gender} className="rise size-full">
                        <use href={gender === 'female' ? '#portrait-bride' : '#portrait-groom'} />
                    </svg>
                )}
            </span>
        </span>
    );
}
