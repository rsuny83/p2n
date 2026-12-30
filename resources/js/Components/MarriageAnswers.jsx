import Panel from '@/Components/Panel';
import { Link } from '@inertiajs/react';

const verdicts = { 100: 'You agree', 75: 'Can fit', 0: 'You differ' };

/** The marriage questions of a member, beside the answers of the person who reads them. */
export default function MarriageAnswers({ name, answers }) {
    const canCompareMore = answers.some(({ yours }) => yours === null);

    return (
        <Panel
            title="Marriage questions"
            action={
                canCompareMore && (
                    <Link href={`${route('my-profile.edit')}#plans`} className="link-underline text-primary">
                        Answer them too, to compare
                    </Link>
                )
            }
        >
            {answers.length === 0 ? (
                <p>{name} has not answered these yet.</p>
            ) : (
                <dl className="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-4">
                    {answers.map(({ question, theirs, yours, percent }) => (
                        <div key={question} className="border-t border-line py-2.5">
                            <dt className="flex items-baseline justify-between gap-3 text-sm text-ink/70">
                                {question}
                                {percent !== null && (
                                    <span className={`shrink-0 font-semibold ${percent === 100 ? 'text-primary' : percent > 0 ? 'text-accent-dark' : ''}`}>{verdicts[percent]}</span>
                                )}
                            </dt>
                            <dd className="font-semibold">{theirs}</dd>
                            {yours !== null && percent < 100 && <dd className="text-sm text-ink/70">You: {yours}</dd>}
                        </div>
                    ))}
                </dl>
            )}
        </Panel>
    );
}
