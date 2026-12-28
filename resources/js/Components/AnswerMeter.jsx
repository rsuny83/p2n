/** Shows how many of the required answers on this step are in. */
export default function AnswerMeter({ answered, total }) {
    return (
        <div className="flex items-center gap-4 text-sm font-semibold" role="status">
            <progress className="path-progress" value={answered} max={total} aria-hidden="true" />
            <span className="shrink-0 text-primary">{answered === total ? 'All done, masha’Allah' : `${answered} of ${total} answered`}</span>
        </div>
    );
}
