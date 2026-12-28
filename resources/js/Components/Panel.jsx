/** The one card of every inner page: a title, an optional link beside it, and the content. */
export default function Panel({ title, action, children, className = '' }) {
    return (
        <section className={`panel ${className}`}>
            {title && (
                <div className="mb-4 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                    <h2 className="text-xl font-semibold text-primary">{title}</h2>
                    {action}
                </div>
            )}
            {children}
        </section>
    );
}
