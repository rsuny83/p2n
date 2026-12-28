import Art from '@/Components/Art';

/** A list without entries: a drawing, what belongs here, and what to do next. */
export default function EmptyState({ icon, couple, title, children, action }) {
    return (
        <div className="panel flex flex-col items-center py-10 text-center">
            <Art icon={icon} couple={couple} size="lg" className="rise" />
            <h2 className="mt-7 text-2xl font-semibold text-primary">{title}</h2>
            {children && <p className="mt-2 max-w-md">{children}</p>}
            {action && <div className="mt-7">{action}</div>}
        </div>
    );
}
