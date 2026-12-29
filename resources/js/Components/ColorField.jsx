import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';

/** Pick a colour, or type its code. */
export default function ColorField({ id, label, value, error, onChange }) {
    return (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <div className="control">
                <input type="color" aria-label={`Pick: ${label}`} value={value} onChange={(event) => onChange(event.target.value)} className="control-swatch" />
                <input
                    id={id}
                    value={value}
                    maxLength="7"
                    spellCheck="false"
                    onChange={(event) => onChange(event.target.value)}
                    className="control-input ps-16 font-mono"
                />
            </div>
            <InputError message={error} className="mt-2" />
        </div>
    );
}
