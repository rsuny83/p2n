import Art from '@/Components/Art';
import Field from '@/Components/Field';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import SelectInput from '@/Components/SelectInput';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useShowFirstError } from '@/useShowFirstError';
import { IdentificationIcon, InboxArrowDownIcon, PaperAirplaneIcon, ServerStackIcon, ShieldCheckIcon, UserIcon } from '@heroicons/react/24/outline';
import { Head, useForm, usePage } from '@inertiajs/react';

export default function MailSettings({ settings, hasPassword, ports, status }) {
    const { auth } = usePage().props;
    const account = useForm({
        ...Object.fromEntries(Object.entries(settings).map(([name, value]) => [name, value ?? ''])),
        password: '',
    });
    const test = useForm({ test_address: auth.user.email });
    useShowFirstError(account.errors);

    const save = (event) => {
        event.preventDefault();
        account.put(route('admin.mail-settings.update'), {
            preserveScroll: true,
            onSuccess: () => account.setData('password', ''),
        });
    };

    const sendTest = (event) => {
        event.preventDefault();
        test.post(route('admin.mail-settings.test'), { preserveScroll: true });
    };

    const field = (name, label, props = {}) => (
        <Field id={name} label={label} value={account.data[name]} onChange={(event) => account.setData(name, event.target.value)} error={account.errors[name]} {...props} />
    );

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Email settings</h1>
                    <p className="mt-1">The account that sends confirmations, password links and notifications.</p>
                </>
            }
            art={<Art icon={PaperAirplaneIcon} />}
        >
            <Head title="Email settings" />

            <div className="page-body">
                {!settings.host && (
                    <p className="rounded-control border border-danger/25 bg-danger/5 p-4">No mail server is saved here yet, so members may not receive any emails.</p>
                )}

                <form onSubmit={save} className="grid gap-4">
                    <div className="page-columns">
                        <div className="page-stack">
                            <Section title="Sender">
                                {field('from_name', 'Sender name', { icon: IdentificationIcon, hint: 'The name people see in their inbox.', maxLength: 60 })}
                                {field('from_address', 'Sender email', {
                                    type: 'email',
                                    hint: 'Usually the same address as the username below.',
                                })}
                            </Section>
                            <Section title="Contact form">
                                <div className="sm:col-span-2">
                                    {field('contact_recipient', 'Send messages to', {
                                        type: 'email',
                                        icon: InboxArrowDownIcon,
                                        placeholder: 'team@yourdomain.com',
                                        hint: 'Everything visitors write on the contact page arrives here. Left empty, it goes to the public email in Brand settings.',
                                    })}
                                </div>
                            </Section>
                        </div>
                        <Section title="Mail server (SMTP)">
                            {field('host', 'Server', { icon: ServerStackIcon, placeholder: 'mail.yourdomain.com', autoCapitalize: 'none', spellCheck: false })}
                            <Field
                                as={SelectInput}
                                id="port"
                                label="Port and security"
                                icon={ShieldCheckIcon}
                                value={account.data.port}
                                onChange={(port) => account.setData('port', port)}
                                error={account.errors.port}
                            >
                                {Object.entries(ports).map(([port, label]) => (
                                    <option key={port} value={port}>
                                        {label}
                                    </option>
                                ))}
                            </Field>
                            {field('username', 'Username', { icon: UserIcon, placeholder: 'hello@yourdomain.com', autoComplete: 'off', autoCapitalize: 'none' })}
                            {field('password', 'Password', {
                                type: 'password',
                                autoComplete: 'new-password',
                                hint: hasPassword ? 'A password is saved. Leave this empty to keep it.' : 'It is stored encrypted and never shown again.',
                            })}
                        </Section>
                    </div>
                    <div>
                        <PrimaryButton disabled={account.processing}>Save email settings</PrimaryButton>
                    </div>
                </form>

                <div className="page-columns">
                    <form onSubmit={sendTest}>
                        <Section title="Send a test email">
                            <Field
                                id="test_address"
                                type="email"
                                label="Send it to"
                                hint={account.isDirty ? 'Save your changes first. The test uses the saved settings.' : 'The test uses the saved settings.'}
                                value={test.data.test_address}
                                onChange={(event) => test.setData('test_address', event.target.value)}
                                error={test.errors.test_address}
                            />
                            <div className="sm:pt-7">
                                <PrimaryButton disabled={test.processing || !settings.host}>
                                    <PaperAirplaneIcon className="size-5" /> {test.processing ? 'Sending…' : 'Send test email'}
                                </PrimaryButton>
                            </div>
                        </Section>
                    </form>
                    <Panel title="Where do I find these?">
                        <div className="leading-relaxed">
                            <p>
                                <strong>Hosting email:</strong> create the address in cPanel under Email Accounts, then copy the outgoing server from Connect Devices.
                            </p>
                            <p className="mt-2">
                                <strong>Gmail:</strong> server smtp.gmail.com, port 465, and an app password from your Google account. Your normal Gmail password will not work.
                            </p>
                        </div>
                    </Panel>
                </div>
            </div>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
