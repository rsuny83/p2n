import { CheckCircleIcon } from '@heroicons/react/24/solid';

export default function PasswordChecklist({ password, confirmation }) {
    const checks = {
        '10 characters or more': password.length >= 10,
        'At least one letter': /\p{L}/u.test(password),
        'At least one number': /\d/.test(password),
        'Both passwords match': password !== '' && password === confirmation,
    };

    return (
        <ul className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
            {Object.entries(checks).map(([label, passed]) => (
                <li key={label} className={`flex items-center gap-2 transition ${passed ? 'font-semibold text-primary' : 'text-ink/65'}`}>
                    <CheckCircleIcon className={`size-5 transition ${passed ? 'text-primary' : 'text-ink/20'}`} aria-hidden="true" />
                    {label}
                    <span className="sr-only">{passed ? '(done)' : '(not yet)'}</span>
                </li>
            ))}
        </ul>
    );
}
