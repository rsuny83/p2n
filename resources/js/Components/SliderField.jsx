import InputError from '@/Components/InputError';

/** One handle on a track, with its value beside it. */
export default function SliderField({ id, label, icon: Icon, min = 0, max, value, valueText = value, onChange, error }) {
    return (
        <div>
            <label htmlFor={id} className="control-label">
                {label}
            </label>
            <div className="control range" style={{ '--high': ((value - min) / (max - min)) * 100 }}>
                <Icon className="control-icon" aria-hidden="true" />
                <output className="range-value w-14" htmlFor={id}>
                    {valueText}
                </output>
                <div className="range-track">
                    <input
                        id={id}
                        type="range"
                        className="range-single"
                        min={min}
                        max={max}
                        value={value}
                        aria-valuetext={String(valueText)}
                        onChange={(event) => onChange(Number(event.target.value))}
                    />
                </div>
            </div>
            <InputError message={error} className="mt-2" />
        </div>
    );
}
