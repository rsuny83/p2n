import Field from '@/Components/Field';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout title="Reset your password">
            <Head title="Forgot Password" />

            <div className="mb-4 text-sm text-ink/70">
                Forgot your password? No problem. Just let us know your email
                address and we will email you a password reset link that will
                allow you to choose a new one.
            </div>

            {status && (
                <div className="mb-4 text-sm font-medium text-primary">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="grid gap-5">
                <Field
                    label="Email"
                    id="email"
                    type="email"
                    name="email"
                    value={data.email}
                    autoComplete="username"
                    isFocused
                    onChange={(e) => setData('email', e.target.value)}
                    error={errors.email}
                />

                <PrimaryButton disabled={processing}>Email me a reset link</PrimaryButton>
            </form>
        </GuestLayout>
    );
}
