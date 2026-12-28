/** Two handles on one track, the React twin of the <x-range-slider> on the public pages. */
export default function RangeField({ label, icon: Icon, min, max, low, high, onChange }) {
    const position = (value) => ((value - min) / (max - min)) * 100;

    return (
        <fieldset>
            <legend className="control-label">{label}</legend>
            <div className="control range" style={{ '--low': position(low), '--high': position(high) }}>
                <Icon className="control-icon" aria-hidden="true" />
                <output className="range-value">
                    {low} – {high}
                </output>
                <div className="range-track">
                    <input
                        type="range"
                        min={min}
                        max={max}
                        value={low}
                        aria-label={`${label}: lowest`}
                        className={position(low) > 50 ? 'z-2' : ''}
                        onChange={(event) => onChange(Math.min(Number(event.target.value), high), high)}
                    />
                    <input
                        type="range"
                        min={min}
                        max={max}
                        value={high}
                        aria-label={`${label}: highest`}
                        onChange={(event) => onChange(low, Math.max(Number(event.target.value), low))}
                    />
                </div>
            </div>
        </fieldset>
    );
}
