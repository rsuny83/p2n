const dayName = (date, options) => new Date(`${date}T00:00:00`).toLocaleDateString('en-GB', options);

/** New profiles per day. The exact number shows on hover, and in the table for screen readers. */
export default function SignUpChart({ days }) {
    const highest = Math.max(...days.map(({ count }) => count), 1);
    const total = days.reduce((sum, { count }) => sum + count, 0);

    return (
        <figure className="flex grow flex-col">
            <figcaption>
                <strong className="font-display text-4xl font-semibold text-primary">{total}</strong> in the last {days.length} days
            </figcaption>
            <div className="mt-6 flex min-h-40 grow items-stretch gap-0.5 border-b border-ink/25" aria-hidden="true">
                {days.map(({ date, count }) => (
                    <div key={date} className="group relative flex flex-1 items-end justify-center">
                        <span className="chart-bar" style={{ '--bar': count / highest }} />
                        <span className="pointer-events-none absolute -top-2 z-1 rounded-control bg-primary-deep px-2.5 py-1 text-sm whitespace-nowrap text-surface opacity-0 transition group-hover:opacity-100 group-first:start-0 group-last:end-0">
                            {dayName(date, { day: 'numeric', month: 'short' })}: <strong>{count}</strong>
                        </span>
                    </div>
                ))}
            </div>
            <p className="mt-2 flex justify-between text-sm text-ink/70" aria-hidden="true">
                <span>{dayName(days[0].date, { day: 'numeric', month: 'short' })}</span>
                <span>Today</span>
            </p>
            {/* In a box, because a table does not shrink by itself and would make the page longer. */}
            <div className="sr-only">
                <table>
                    <caption>New profiles per day</caption>
                    <tbody>
                        {days.map(({ date, count }) => (
                            <tr key={date}>
                                <th scope="row">{dayName(date, { day: 'numeric', month: 'long' })}</th>
                                <td>{count}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </figure>
    );
}
