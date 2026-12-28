/** The greeting at the top of a dashboard. */
export default function Banner({ title, children, action }) {
    return (
        <section className="relative isolate flex flex-wrap items-center justify-between gap-x-8 gap-y-4 overflow-hidden rounded-card bg-primary px-5 py-5 text-surface sm:px-7">
            <span className="arch lattice absolute end-60 top-2 -z-10 h-56 w-44 text-accent/30 max-md:hidden lg:end-72" aria-hidden="true" />
            <div className="min-w-0 max-w-2xl">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <div className="mt-1 text-surface/90">{children}</div>
            </div>
            {action}
        </section>
    );
}
