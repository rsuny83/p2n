import Art from '@/Components/Art';
import Field from '@/Components/Field';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { DocumentTextIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';

const examples = [
    ['## Your rights', 'A heading'],
    ['### In detail', 'A smaller heading'],
    ['**important**', 'Bold text'],
    ['- first point', 'A list, each point on its own line'],
    ['1. first step', 'A numbered list'],
    ['[our site](https://…)', 'A link'],
];

export default function Edit({ page }) {
    const { data, setData, put, processing, errors } = useForm({ body: page.body });

    const save = (event) => {
        event.preventDefault();
        put(route('admin.content.update', page.slug));
    };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <Link href={route('admin.content.index')} className="link-underline text-sm text-primary">
                        Pages and stories
                    </Link>
                    <h1>{page.title}</h1>
                    <p>As soon as you save, everybody can read this text on the website.</p>
                </>
            }
            art={<Art icon={DocumentTextIcon} />}
        >
            <Head title={page.title} />

            <form onSubmit={save} className="page-body items-start lg:grid-cols-[minmax(0,2.4fr)_minmax(0,1fr)]">
                <section className="panel">
                    <Field
                        id="body"
                        label="Text"
                        icon={DocumentTextIcon}
                        multiline
                        rows={26}
                        maxLength={200000}
                        placeholder="Paste the text from your solicitor here."
                        value={data.body}
                        onChange={(event) => setData('body', event.target.value)}
                        error={errors.body}
                    />
                </section>
                <div className="grid gap-4 lg:sticky lg:top-24">
                    <Panel title="Save">
                        <p>Leave the text empty to show “This page is being prepared” again.</p>
                        <div className="mt-4 flex flex-wrap items-center gap-4">
                            <PrimaryButton disabled={processing}>{processing ? 'Saving…' : 'Save and publish'}</PrimaryButton>
                            <a href={route(page.slug)} target="_blank" rel="noopener" className="link-underline text-primary">
                                Open the page
                            </a>
                        </div>
                    </Panel>
                    <Panel title="Headings and lists">
                        <p>Leave an empty line between paragraphs. For more, type it like this:</p>
                        <dl className="mt-3 grid gap-2">
                            {examples.map(([code, meaning]) => (
                                <div key={code} className="flex flex-col-reverse border-t border-line pt-2">
                                    <dt className="text-sm text-ink/70">{meaning}</dt>
                                    <dd>
                                        <code className="text-sm">{code}</code>
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </Panel>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
