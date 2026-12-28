import Field from '@/Components/Field';
import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout title="Confirm it is you">
            <Head title="Confirm Password" />

            <div className="mb-4 text-sm text-ink/70">
                This is a secure area of the application. Please confirm your
                password before continuing.
            </div>

            <form onSubmit={submit} className="grid gap-5">
                <Field
                    label="Password"
                    id="password"
                    type="password"
                    name="password"
                    value={data.password}
                    isFocused
                    onChange={(e) => setData('password', e.target.value)}
                    error={errors.password}
                />

                <PrimaryButton disabled={processing}>Confirm</PrimaryButton>
            </form>
        </GuestLayout>
    );
}
