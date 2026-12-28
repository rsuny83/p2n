/** An on/off switch with an explanation. */
export default function Toggle({ id, label, hint, checked, onChange }) {
    return (
        <label htmlFor={id} className="flex cursor-pointer items-start justify-between gap-6">
            <span>
                <span className="block font-semibold">{label}</span>
                {hint && (
                    <span id={`${id}-hint`} className="mt-1 block text-sm text-ink/70">
                        {hint}
                    </span>
                )}
            </span>
            <input
                id={id}
                type="checkbox"
                role="switch"
                checked={checked}
                onChange={(event) => onChange(event.target.checked)}
                aria-describedby={hint ? `${id}-hint` : undefined}
                className="toggle"
            />
        </label>
    );
}
