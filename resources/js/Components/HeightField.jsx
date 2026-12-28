import InputError from '@/Components/InputError';
import { ArrowsUpDownIcon } from '@heroicons/react/24/outline';

/** A slider over the heights the server offers (centimetres => label). */
export default function HeightField({ heights, value, onChange, error }) {
    const options = Object.entries(heights);
    const chosen = options.findIndex(([centimetres]) => centimetres === String(value));
    const position = chosen === -1 ? 12 : chosen;

    return (
        <div>
            <label htmlFor="height_cm" className="control-label">
                Height
            </label>
            <div className="control range" style={{ '--high': (position / (options.length - 1)) * 100 }}>
                <ArrowsUpDownIcon className="control-icon" aria-hidden="true" />
                <output className="range-value w-32" htmlFor="height_cm">
                    {chosen === -1 ? 'Slide to choose' : options[chosen][1]}
                </output>
                <div className="range-track">
                    <input
                        id="height_cm"
                        type="range"
                        className="range-single"
                        min="0"
                        max={options.length - 1}
                        value={position}
                        aria-valuetext={options[position][1]}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? 'height_cm-error' : undefined}
                        onChange={(event) => onChange(options[event.target.value][0])}
                        onPointerUp={(event) => onChange(options[event.target.value][0])}
                    />
                </div>
            </div>
            <InputError id="height_cm-error" message={error} className="mt-2" />
        </div>
    );
}
