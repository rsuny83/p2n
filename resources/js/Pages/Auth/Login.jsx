import Checkbox from '@/Components/Checkbox';
import Field from '@/Components/Field';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout
            title="Welcome back"
            intro="Log in to continue your search."
        >
            <Head title="Log in" />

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

                <Field
                    label="Password"
                    id="password"
                    type="password"
                    name="password"
                    value={data.password}
                    autoComplete="current-password"
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex items-center gap-2.5">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) =>
                                setData('remember', e.target.checked)
                            }
                        />
                        Remember me
                    </label>
                    {canResetPassword && (
                        <Link href={route('password.request')} className="link-underline text-sm text-primary">
                            Forgot your password?
                        </Link>
                    )}
                </div>

                <PrimaryButton disabled={processing}>Log in</PrimaryButton>
            </form>

            <p className="mt-6 border-t border-ink/10 pt-5 text-center">
                New here?{' '}
                <Link href={route('register')} className="link-underline text-primary">
                    Create an account
                </Link>
            </p>
        </GuestLayout>
    );
}
