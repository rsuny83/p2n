import Panel from '@/Components/Panel';

/** A panel with two columns of fields, used on the settings pages. */
export default function Section({ title, children }) {
    return (
        <Panel title={title}>
            <div className="grid gap-4 sm:grid-cols-2">{children}</div>
        </Panel>
    );
}
