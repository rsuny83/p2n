import AnswerMeter from '@/Components/AnswerMeter';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileQuestions, { minimumLength } from '@/Components/ProfileQuestions';
import GuestLayout from '@/Layouts/GuestLayout';
import { signUpSteps } from '@/signUpSteps';
import { useShowFirstError } from '@/useShowFirstError';
import { ArrowRightIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';

const texts = {
    background: ['Your background', 'These answers help us suggest people who suit you.'],
    faith: ['Faith and daily life', 'Answer honestly. There is no perfect profile.'],
    plans: ['Marriage questions', 'They show who shares your plans for faith, family and the future. Skip any you like.'],
    photos: ['Your photos', 'You can skip the pictures for now, but choose who may see them.'],
    words: ['In your own words', 'This is what people read first. A few real sentences are better than a long list.'],
};

const questions = {
    background: ['marital_status', 'children', 'ethnicity', 'height_cm', 'education', 'occupation', 'residency'],
    faith: ['religious_practice', 'prayer', 'maslak', 'hijab_or_beard', 'smoking', 'relocate'],
    plans: [],
    photos: ['photo_privacy'],
    words: ['about_me', 'looking_for'],
};

const optional = ['residency', 'maslak'];

export default function ProfileBuilder(props) {
    // A new form for every step, filled with the saved answers.
    return <StepForm key={props.step} {...props} />;
}

function StepForm({ step, profile, summary, photos, ...questionProps }) {
    const steps = Object.keys(questions);
    const previous = steps[steps.indexOf(step) - 1];
    const isLast = step === steps.at(-1);
    const isOptional = step === 'plans';
    const names = isOptional ? Object.keys(questionProps.marriageQuestions) : questions[step];
    const { data, setData, put, processing, errors, setError, clearErrors } = useForm(
        Object.fromEntries(names.map((name) => [name, profile[name] ?? ''])),
    );

    useShowFirstError(errors);

    const required = names.filter((name) => !optional.includes(name));
    const isAnswered = (name) => (step === 'words' ? data[name].trim().length >= minimumLength : data[name] !== '');
    const missing = required.filter((name) => !isAnswered(name));

    const answer = (name) => (value) => {
        setData(name, value);
        clearErrors(name);
    };

    const submit = (event) => {
        event.preventDefault();

        if (missing.length && !isOptional) {
            setError(
                Object.fromEntries(
                    missing.map((name) => [
                        name,
                        step === 'words' ? `Please write at least ${minimumLength} characters.` : 'Please answer this one.',
                    ]),
                ),
            );

            return;
        }

        put(route('profile-builder.update', step), { preserveScroll: 'errors' });
    };

    return (
        <GuestLayout steps={signUpSteps} step={step} title={texts[step][0]}
            intro={texts[step][1]}
            preview={{ ...summary, gender: profile.gender, photoUrl: photos[0]?.url, occupation: data.occupation ?? profile.occupation }}
        >
            <Head title={texts[step][0]} />

            <form onSubmit={submit} className="grid gap-7" noValidate>
                <AnswerMeter answered={required.length - missing.length} total={required.length} />

                <ProfileQuestions {...questionProps} {...{ step, data, answer, errors }} gender={profile.gender} photos={photos} />

                <div className="flex items-center justify-between gap-4 border-t border-ink/10 pt-6">
                    <Link href={previous ? route('profile-builder.edit', previous) : route('dashboard')} className="link-underline text-primary">
                        {previous ? 'Back' : 'Finish later'}
                    </Link>
                    <PrimaryButton disabled={processing}>
                        {isLast ? 'Send for review' : 'Save and continue'} <ArrowRightIcon className="size-5" />
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
