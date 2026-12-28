import InputError from '@/Components/InputError';
import SelectInput from '@/Components/SelectInput';
import { CalendarDaysIcon } from '@heroicons/react/24/outline';
import { useState } from 'react';

const months = Array.from({ length: 12 }, (_, month) =>
    new Date(2000, month, 1).toLocaleString('en-GB', { month: 'long' }),
);

const range = (from, to) => Array.from({ length: Math.abs(to - from) + 1 }, (_, index) => from + index * Math.sign(to - from));

/** Day, month and year dropdowns that report one YYYY-MM-DD value. */
export default function DateOfBirthField({ value, onChange, age, error, minimumAge, maximumAge }) {
    const [year = '', month = '', day = ''] = value.split('-');
    const [parts, setParts] = useState({ day, month, year });
    const thisYear = new Date().getFullYear();

    const change = (part) => (selected) => {
        const next = { ...parts, [part]: selected };
        setParts(next);
        onChange(next.day && next.month && next.year ? `${next.year}-${next.month}-${next.day}` : '');
    };

    const pad = (number) => String(number).padStart(2, '0');

    return (
        <fieldset aria-describedby={error ? 'date_of_birth-error' : undefined}>
            <legend className="control-label">Date of birth</legend>
            <div className="date-parts grid grid-cols-[1fr_1.4fr_1.1fr] gap-2.5 sm:grid-cols-[1.1fr_1.3fr_1fr]">
                <SelectInput aria-label="Day" data-search="Day" icon={CalendarDaysIcon} value={parts.day} onChange={change('day')}>
                    <option value="">Day</option>
                    {range(1, 31).map((number) => (
                        <option key={number} value={pad(number)}>
                            {number}
                        </option>
                    ))}
                </SelectInput>
                <SelectInput aria-label="Month" data-search="Month" value={parts.month} onChange={change('month')}>
                    <option value="">Month</option>
                    {months.map((name, index) => (
                        <option key={name} value={pad(index + 1)}>
                            {name}
                        </option>
                    ))}
                </SelectInput>
                <SelectInput aria-label="Year" data-search="Year" value={parts.year} onChange={change('year')}>
                    <option value="">Year</option>
                    {range(thisYear - minimumAge, thisYear - maximumAge - 1).map((number) => (
                        <option key={number} value={number}>
                            {number}
                        </option>
                    ))}
                </SelectInput>
            </div>
            <p className="mt-2 text-sm text-ink/70" role="status">
                {age === null
                    ? 'Members see your age, not your date of birth.'
                    : age < minimumAge
                      ? `You can join when you are ${minimumAge}.`
                      : `You are ${age}. Members see your age, not your date of birth.`}
            </p>
            <InputError id="date_of_birth-error" message={error} className="mt-2" />
        </fieldset>
    );
}
