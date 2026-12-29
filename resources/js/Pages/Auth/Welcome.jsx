import Field from '@/Components/Field';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';

export default function Welcome({ firstName, email, url }) {
    const { data, setData, post, processing, errors, reset } = useForm({ password: '', password_confirmation: '' });

    const save = (event) => {
        event.preventDefault();
        post(url, { onFinish: () => reset() });
    };

    const field = (name) => ({
        id: name,
        name,
        type: 'password',
        autoComplete: 'new-password',
        value: data[name],
        error: errors[name],
        onChange: (event) => setData(name, event.target.value),
    });

    return (
        <GuestLayout title={`Welcome, ${firstName}`}>
            <Head title="Choose your password" />

            <p className="mb-5">
                Your form has arrived. Choose a password, and next time you log in with <strong className="break-all">{email}</strong>.
            </p>
            <form onSubmit={save} className="grid gap-5">
                <input type="hidden" name="username" autoComplete="username" value={email} readOnly />
                <Field {...field('password')} label="Password" hint="At least 10 characters, with letters and numbers." isFocused />
                <Field {...field('password_confirmation')} label="Same password again" />
                <PrimaryButton disabled={processing}>Open my account</PrimaryButton>
            </form>
        </GuestLayout>
    );
}
