export default function PrimaryButton({
    className = '',
    disabled,
    children,
    ...props
}) {
    return (
        <button
            {...props}
            className={`lift btn-primary ${className}`}
            disabled={disabled}
        >
            {children}
        </button>
    );
}
