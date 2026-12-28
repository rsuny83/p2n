export default function DangerButton({
    className = '',
    disabled,
    children,
    ...props
}) {
    return (
        <button
            {...props}
            className={
                `inline-flex min-h-11 items-center rounded-control border border-transparent bg-danger px-5 font-semibold text-panel transition duration-150 ease-in-out hover:bg-danger focus:outline-none focus:ring-2 focus:ring-danger focus:ring-offset-2 active:bg-danger ${
                    disabled && 'opacity-25'
                } ` + className
            }
            disabled={disabled}
        >
            {children}
        </button>
    );
}
