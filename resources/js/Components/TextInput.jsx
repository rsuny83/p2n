import { EnvelopeIcon, EyeIcon, EyeSlashIcon, LinkIcon, LockClosedIcon, PhoneIcon } from '@heroicons/react/24/outline';
import { forwardRef, useEffect, useImperativeHandle, useRef, useState } from 'react';

const iconsByType = {
    email: EnvelopeIcon,
    password: LockClosedIcon,
    tel: PhoneIcon,
    url: LinkIcon,
};

export default forwardRef(function TextInput(
    { type = 'text', icon, className = '', isFocused = false, multiline = false, ...props },
    ref,
) {
    const localRef = useRef(null);
    const [isRevealed, setIsRevealed] = useState(false);
    const Icon = icon ?? iconsByType[type];
    const Input = multiline ? 'textarea' : 'input';

    useImperativeHandle(ref, () => ({
        focus: () => localRef.current?.focus(),
    }));

    useEffect(() => {
        if (isFocused) {
            localRef.current?.focus();
        }
    }, [isFocused]);

    return (
        <div className={`control ${className}`}>
            {Icon && <Icon className="control-icon" aria-hidden="true" />}
            <Input
                {...props}
                type={multiline ? undefined : isRevealed ? 'text' : type}
                className="control-input"
                ref={localRef}
            />
            {type === 'password' && (
                <button
                    type="button"
                    className="control-action"
                    aria-label={isRevealed ? 'Hide password' : 'Show password'}
                    onClick={() => setIsRevealed(!isRevealed)}
                >
                    {isRevealed ? <EyeSlashIcon className="size-5" /> : <EyeIcon className="size-5" />}
                </button>
            )}
        </div>
    );
});
