import Art from '@/Components/Art';
import DateOfBirthField from '@/Components/DateOfBirthField';
import Field from '@/Components/Field';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileQuestions from '@/Components/ProfileQuestions';
import SelectInput from '@/Components/SelectInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ageOn } from '@/ageOn';
import { signUpSteps } from '@/signUpSteps';
import { useShowFirstError } from '@/useShowFirstError';
import { MapPinIcon } from '@heroicons/react/24/outline';
import { IdentificationIcon as IdentificationArtIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect } from 'react';

const steps = ['background', 'faith', 'photos', 'words', 'plans'];

export default function Edit({ profile: { gender, ...answers }, photos, cities, ages: [minimumAge, maximumAge], ...questionProps }) {
    const { data, setData, put, processing, errors, clearErrors, isDirty } = useForm(
        Object.fromEntries(Object.entries(answers).map(([name, value]) => [name, value ?? ''])),
    );

    useShowFirstError(errors);

    // Links such as /my-profile/edit#photos open at that part.
    useEffect(() => {
        document.getElementById(window.location.hash.slice(1))?.scrollIntoView();
    }, []);

    const answer = (name) => (value) => {
        setData(name, value);
        clearErrors(name);
    };

    const save = (event) => {
        event.preventDefault();
        put(route('my-profile.update'), { preserveScroll: 'errors' });
    };

    const part = (step) => (
        <div id={step} className="grid scroll-mt-24">
            <Panel title={signUpSteps[step]}>
                <ProfileQuestions {...questionProps} {...{ step, gender, data, answer, errors, photos }} />
            </Panel>
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Edit my profile</h1>
                    <p>Everything you told us, on one page. Our team reads new answers before other members see your profile again. Marriage questions and photo privacy change right away.</p>
                </>
            }
            art={<Art icon={IdentificationArtIcon} />}
        >
            <Head title="Edit my profile" />

            <form onSubmit={save} className="page-body" noValidate>
                <nav aria-label="Parts of the profile" className="flex flex-wrap gap-2">
                    {['you', ...steps].map((step) => (
                        <a key={step} href={`#${step}`} className="chip">
                            {signUpSteps[step]}
                        </a>
                    ))}
                </nav>

                <div className="page-columns">
                    <div className="page-stack">
                        <div id="you" className="scroll-mt-24">
                            <Panel title={signUpSteps.you}>
                                <div className="grid items-start gap-7">
                                    <DateOfBirthField
                                        value={data.date_of_birth}
                                        onChange={answer('date_of_birth')}
                                        age={ageOn(new Date(), data.date_of_birth)}
                                        minimumAge={minimumAge}
                                        maximumAge={maximumAge}
                                        error={errors.date_of_birth}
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
                                        {[...new Set([...cities, answers.city])].map((city) => (
                                            <option key={city} value={city}>
                                                {city}
                                            </option>
                                        ))}
                                    </Field>
                                </div>
                            </Panel>
                        </div>
                        {part('background')}
                    </div>
                    {part('faith')}
                    {part('photos')}
                    {part('words')}
                </div>
                {part('plans')}

                <div className="sticky bottom-20 z-20 flex flex-wrap items-center justify-between gap-4 rounded-card border border-line bg-panel p-4 shadow-xl shadow-primary-deep/15 lg:bottom-6">
                    <p role="status" className="font-semibold max-sm:hidden">
                        {isDirty ? 'You have changes that are not saved yet.' : 'No changes yet.'}
                    </p>
                    <div className="flex items-center gap-5">
                        <Link href={route('my-profile.show')} className="link-underline text-primary">
                            Cancel
                        </Link>
                        <PrimaryButton disabled={processing || !isDirty}>Save changes</PrimaryButton>
                    </div>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
