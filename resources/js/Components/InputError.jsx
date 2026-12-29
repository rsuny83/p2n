export default function InputError({ message, className = '', ...props }) {
    return message ? (
        <p
            {...props}
            data-error
            className={'text-sm text-danger ' + className}
        >
            {message}
        </p>
    ) : null;
}
