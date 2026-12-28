/** Tick one or more short answers. */
export default function ChipGroup({ name, label, options, values = [], onChange }) {
    const toggle = (key) => onChange(values.includes(key) ? values.filter((value) => value !== key) : [...values, key]);

    return (
        <fieldset>
            <legend className="control-label">{label}</legend>
            <div className="flex flex-wrap gap-2">
                {Object.entries(options).map(([key, text]) => (
                    <label key={key} className="chip">
                        <input type="checkbox" name={`${name}[]`} value={key} checked={values.includes(key)} onChange={() => toggle(key)} className="sr-only" />
                        {text}
                    </label>
                ))}
            </div>
        </fieldset>
    );
}
