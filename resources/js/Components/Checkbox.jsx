export default function Checkbox({ className = '', ...props }) {
    return (
        <input
            {...props}
            type="checkbox"
            className={
                'size-5 rounded-control border-ink/25 text-primary shadow-sm focus:ring-primary ' +
                className
            }
        />
    );
}
