import AnswerMeter from '@/Components/AnswerMeter';
import Checkbox from '@/Components/Checkbox';
import ChoiceField from '@/Components/ChoiceField';
import DateOfBirthField from '@/Components/DateOfBirthField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import PasswordChecklist from '@/Components/PasswordChecklist';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileArch from '@/Components/ProfileArch';
import SelectInput from '@/Components/SelectInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { ageOn } from '@/ageOn';
import { signUpSteps } from '@/signUpSteps';
import { useShowFirstError } from '@/useShowFirstError';
import { ArrowRightIcon, BuildingLibraryIcon, MapPinIcon, UserIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const firstStep = {
    gender: 'Please choose one.',
    date_of_birth: 'Please choose the day, month and year.',
    city: 'Please choose the town or city you live in.',
};

export default function Register({ genders, cities, minimumAge, maximumAge, invitedBy, mosqueDiscount }) {
    const [step, setStep] = useState('you');
    const { data, setData, post, processing, errors, setError, clearErrors, reset } = useForm({
        gender: '',
        date_of_birth: '',
        city: '',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        consent: false,
    });

    useShowFirstError(errors);

    const age = ageOn(new Date(), data.date_of_birth);
    const answered = Object.keys(firstStep).filter((name) => data[name]).length;

    const answer = (name) => (value) => {
        setData(name, value);
        clearErrors(name);
    };

    const type = (event) => answer(event.target.name)(event.target.value);

    const submit = (event) => {
        event.preventDefault();

        if (step === 'you') {
            const missing = Object.entries(firstStep).filter(([name]) => !data[name]);

            if (age !== null && age < minimumAge) {
                missing.push(['date_of_birth', `You must be ${minimumAge} or over to join.`]);
            }

            if (missing.length) {
                setError(Object.fromEntries(missing));
            } else {
                setStep('account');
            }

            return;
        }

        post(route('register'), {
            onError: (failed) => {
                reset('password', 'password_confirmation');

                if (Object.keys(firstStep).some((name) => failed[name])) {
                    setStep('you');
                }
            },
        });
    };

    return (
        <GuestLayout
            steps={signUpSteps}
            step={step}
            preview={{ name: data.name, gender: data.gender, city: data.city, age: age >= minimumAge ? age : null }}
            title={step === 'you' ? 'Bismillah, let us begin' : 'Create your account'}
            intro={
                step === 'you'
                    ? 'Three quick questions first. It takes about five minutes to finish everything, and you can stop and come back.'
                    : 'Your email and password stay private. Other members never see them.'
            }
        >
            <Head title="Create your profile" />

            <form onSubmit={submit} className="grid gap-6" noValidate>
                {invitedBy && (
                    <p className="flex items-center gap-4 rounded-control bg-surface-alt p-4">
                        <BuildingLibraryIcon className="size-7 shrink-0 text-accent-dark" aria-hidden="true" />
                        <span>
                            <strong className="block">You were invited by {invitedBy}</strong>
                            {mosqueDiscount > 0 && <span className="block font-medium">Your first membership payment will be {mosqueDiscount}% lower.</span>}
                            <span className="text-sm">We note which mosque introduced you. The mosque cannot see your profile.</span>
                        </span>
                    </p>
                )}
                {step === 'you' ? (
                    <>
                        <AnswerMeter answered={answered} total={3} />
                        <ChoiceField
                            name="gender"
                            label="I am a"
                            options={genders}
                            art={(gender) => <ProfileArch gender={gender} className="h-24 w-18" />}
                            value={data.gender}
                            onChange={answer('gender')}
                            error={errors.gender}
                        />
                        <DateOfBirthField
                            value={data.date_of_birth}
                            onChange={answer('date_of_birth')}
                            age={age}
                            error={errors.date_of_birth}
                            minimumAge={minimumAge}
                            maximumAge={maximumAge}
                        />
                        <Field
                            as={SelectInput}
                            id="city"
                            label="I live in"
                            icon={MapPinIcon}
                            value={data.city}
                            onChange={answer('city')}
                            error={errors.city}
                            data-create=""
                            data-search="Search or type a town"
                        >
                            <option value="">Choose your town or city</option>
                            {[...new Set([...cities, data.city].filter(Boolean))].map((city) => (
                                <option key={city} value={city}>
                                    {city}
                                </option>
                            ))}
                        </Field>
                        <PrimaryButton>
                            Continue <ArrowRightIcon className="size-5" />
                        </PrimaryButton>
                    </>
                ) : (
                    <>
                        <Field
                            id="name"
                            name="name"
                            label="Your name"
                            icon={UserIcon}
                            value={data.name}
                            onChange={type}
                            error={errors.name}
                            autoComplete="name"
                        />
                        <Field
                            id="email"
                            name="email"
                            type="email"
                            label="Email"
                            hint="We will send you a link to confirm it."
                            value={data.email}
                            onChange={type}
                            error={errors.email}
                            autoComplete="username"
                        />
                        <div className="grid gap-6 sm:grid-cols-2">
                            <Field
                                id="password"
                                name="password"
                                type="password"
                                label="Password"
                                value={data.password}
                                onChange={type}
                                error={errors.password}
                                autoComplete="new-password"
                            />
                            <Field
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                label="Password again"
                                value={data.password_confirmation}
                                onChange={type}
                                error={errors.password_confirmation}
                                autoComplete="new-password"
                            />
                        </div>
                        <PasswordChecklist password={data.password} confirmation={data.password_confirmation} />
                        <div>
                            <label className="flex gap-3 rounded-control bg-surface p-4 leading-relaxed">
                                <Checkbox
                                    name="consent"
                                    className="mt-0.5 shrink-0"
                                    checked={data.consent}
                                    onChange={(event) => answer('consent')(event.target.checked)}
                                />
                                <span>
                                    I agree to the{' '}
                                    <a href={route('terms')} target="_blank" className="link-underline text-primary">
                                        Terms
                                    </a>{' '}
                                    and{' '}
                                    <a href={route('privacy')} target="_blank" className="link-underline text-primary">
                                        Privacy policy
                                    </a>
                                    , and to my answers about faith and ethnicity being shown on my profile and used to find
                                    matches.
                                </span>
                            </label>
                            <InputError message={errors.consent} className="mt-2" />
                        </div>
                        <div className="flex items-center justify-between gap-4">
                            <button type="button" onClick={() => setStep('you')} className="link-underline text-primary">
                                Back
                            </button>
                            <PrimaryButton disabled={processing}>Create account</PrimaryButton>
                        </div>
                    </>
                )}
            </form>

            <p className="mt-7 border-t border-ink/10 pt-5 text-center">
                Already a member?{' '}
                <Link href={route('login')} className="link-underline text-primary">
                    Log in
                </Link>
            </p>
        </GuestLayout>
    );
}
