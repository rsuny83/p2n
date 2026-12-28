import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { forwardRef } from 'react';

/** Label, control, hint and error in one. Pass `as={SelectInput}` for a dropdown. */
export default forwardRef(function Field(
    { as: Control = TextInput, id, label, hint, error, className = '', ...props },
    ref,
) {
    const description = [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ');

    return (
        <div className={className}>
            <InputLabel htmlFor={id} value={label} />
            <Control
                {...props}
                {...(ref && { ref })}
                id={id}
                aria-invalid={error ? true : undefined}
                aria-describedby={description || undefined}
            />
            {hint && (
                <p id={`${id}-hint`} className="mt-2 text-sm text-ink/70">
                    {hint}
                </p>
            )}
            <InputError id={`${id}-error`} message={error} className="mt-2" />
        </div>
    );
});
