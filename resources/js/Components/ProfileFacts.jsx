import Panel from '@/Components/Panel';

/** The texts and short answers of a profile, the same on every page that shows one. */
export default function ProfileFacts({ aboutTitle = 'About me', aboutMe, lookingFor, answers, note }) {
    return (
        <>
            <div className="grid gap-4 lg:grid-cols-2">
                {[
                    [aboutTitle, aboutMe],
                    ['Looking for', lookingFor],
                ].map(([title, text]) => (
                    <Panel key={title} title={title}>
                        <p className="leading-relaxed break-words whitespace-pre-line">{text}</p>
                    </Panel>
                ))}
            </div>
            <Panel title="In short">
                <dl className="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-4">
                    {Object.entries(answers).map(([question, answer]) => (
                        <div key={question} className="border-t border-line py-2.5">
                            <dt className="text-sm text-ink/70">{question}</dt>
                            <dd className="font-semibold break-words">{answer}</dd>
                        </div>
                    ))}
                </dl>
                {note && <p className="mt-4 text-sm text-ink/70">{note}</p>}
            </Panel>
        </>
    );
}
