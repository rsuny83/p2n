import InputError from '@/Components/InputError';

const columnClasses = { 1: '', 2: 'sm:grid-cols-2', 3: 'sm:grid-cols-3' };

/** A question with a handful of answers, shown as tappable cards. */
export default function ChoiceField({ name, label, hint, options, optionHints = {}, value, onChange, error, art, columns = 2 }) {
    return (
        <fieldset aria-describedby={error ? `${name}-error` : undefined}>
            <legend className="control-label">{label}</legend>
            {hint && <p className="-mt-1 mb-2 text-sm text-ink/70">{hint}</p>}
            <div className={`grid gap-2.5 ${columnClasses[columns]}`}>
                {Object.entries(options).map(([key, text]) => (
                    <label key={key} className={`choice ${art ? 'choice-tall' : ''}`}>
                        <input
                            type="radio"
                            name={name}
                            value={key}
                            checked={value === key}
                            onChange={() => onChange(key)}
                            className="sr-only"
                        />
                        <span className={art && 'pb-3'}>{text}
                            {optionHints[key] && <span className="block text-sm font-normal opacity-80">{optionHints[key]}</span>}
                        </span>
                        {art?.(key)}
                    </label>
                ))}
            </div>
            <InputError id={`${name}-error`} message={error} className="mt-2" />
        </fieldset>
    );
}
