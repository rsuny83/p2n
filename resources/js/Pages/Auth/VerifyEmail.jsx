import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function VerifyEmail({ status, isRequired }) {
    const { post, processing, errors } = useForm({});
    const { auth } = usePage().props;

    const submit = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout title="Check your email">
            <Head title="Email Verification" />

            <p className="mb-5 leading-relaxed">
                We sent a link to <strong className="break-words">{auth.user.email}</strong>. Open it to confirm your address.
                Nothing there? Check your spam folder, or ask for a new link.
                Is the address wrong?{' '}
                <Link href={route('profile.edit')} className="link-underline text-primary">
                    Change it in your settings
                </Link>
            </p>

            {status === 'verification-link-sent' && (
                <p role="status" className="mb-5 notice">
                    A new link is on its way.
                </p>
            )}

            <InputError message={errors.email} className="mb-5" />

            <form onSubmit={submit}>
                <div className="mt-4 flex items-center justify-between">
                    <PrimaryButton disabled={processing}>
                        Send a new link
                    </PrimaryButton>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="link-underline text-sm text-primary"
                    >
                        Log out
                    </Link>
                </div>
            </form>

            {!isRequired && (
                <p className="mt-6 border-t border-ink/10 pt-5 text-center">
                    <Link href={route('dashboard')} className="link-underline text-primary">
                        Do this later and continue
                    </Link>
                </p>
            )}
        </GuestLayout>
    );
}
