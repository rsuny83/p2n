import Art from '@/Components/Art';
import Checkbox from '@/Components/Checkbox';
import ChoiceField from '@/Components/ChoiceField';
import DateOfBirthField from '@/Components/DateOfBirthField';
import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import ProfileQuestions from '@/Components/ProfileQuestions';
import SelectInput from '@/Components/SelectInput';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { ageOn } from '@/ageOn';
import { signUpSteps } from '@/signUpSteps';
import { useShowFirstError } from '@/useShowFirstError';
import { BuildingLibraryIcon, ClipboardDocumentListIcon, EnvelopeIcon, MapPinIcon, UserIcon } from '@heroicons/react/24/outline';
import { Head, Link, useForm } from '@inertiajs/react';

const empty = {
    name: '',
    email: '',
    gender: '',
    date_of_birth: '',
    city: '',
    marital_status: '',
    children: '',
    ethnicity: '',
    height_cm: '',
    education: '',
    occupation: '',
    residency: '',
    religious_practice: '',
    prayer: '',
    maslak: '',
    hijab_or_beard: '',
    smoking: '',
    relocate: '',
    photo_privacy: '',
    marriage_timing: '',
    future_home: '',
    future_children: '',
    schooling: '',
    work_and_home: '',
    money: '',
    faith_at_home: '',
    family_role: '',
    about_me: '',
    looking_for: '',
    consent: false,
};

function Form({ mosques, chosen, cities, options, heights, marriageQuestions, privacyHints, ages: [minimumAge, maximumAge] }) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({ ...empty, mosque_partner_id: chosen ?? '' });

    useShowFirstError(errors);

    const answer = (name) => (value) => {
        setData((answers) => ({ ...answers, [name]: value, ...(name === 'gender' && { hijab_or_beard: '' }) }));
        clearErrors(name);
    };

    const field = (name) => ({ id: name, value: data[name], error: errors[name], onChange: (event) => answer(name)(event.target.value) });

    const save = (event) => {
        event.preventDefault();
        post(route('admin.paper-registrations.store'), { preserveScroll: 'errors' });
    };

    const part = (step) => (
        <Panel title={signUpSteps[step]}>
            <ProfileQuestions {...{ step, gender: data.gender, data, answer, errors, options, heights, marriageQuestions }} />
        </Panel>
    );

    return (
        <form onSubmit={save} className="page-body" noValidate>
            <div className="page-columns">
                <div className="page-stack">
                    <Panel title="The person">
                        <div className="grid gap-6">
                            <Field as={SelectInput} id="mosque_partner_id" label="Form came from" icon={BuildingLibraryIcon} value={data.mosque_partner_id} onChange={answer('mosque_partner_id')} error={errors.mosque_partner_id}>
                                <option value="">No mosque</option>
                                {mosques.map(({ id, name, city }) => (
                                    <option key={id} value={id}>
                                        {name}, {city}
                                    </option>
                                ))}
                            </Field>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <Field {...field('name')} label="Full name" icon={UserIcon} autoComplete="off" maxLength={255} />
                                <Field {...field('email')} type="email" label="Email address" icon={EnvelopeIcon} autoComplete="off" hint="They choose their password with a link we send here." />
                            </div>
                            <ChoiceField name="gender" label="This person is a" options={options.gender} value={data.gender} onChange={answer('gender')} error={errors.gender} />
                            <DateOfBirthField
                                value={data.date_of_birth}
                                onChange={answer('date_of_birth')}
                                age={ageOn(new Date(), data.date_of_birth)}
                                minimumAge={minimumAge}
                                maximumAge={maximumAge}
                                error={errors.date_of_birth}
                            />
                            <Field as={SelectInput} id="city" label="Lives in" icon={MapPinIcon} value={data.city} onChange={answer('city')} error={errors.city} data-create="" data-search="Search or type a town">
                                <option value="">Choose</option>
                                {cities.map((city) => (
                                    <option key={city} value={city}>
                                        {city}
                                    </option>
                                ))}
                            </Field>
                        </div>
                    </Panel>
                    {data.gender ? (
                        part('faith')
                    ) : (
                        <Panel title={signUpSteps.faith}>
                            <p>Choose woman or man first. The questions here depend on it.</p>
                        </Panel>
                    )}
                </div>
                <div className="page-stack">
                    {part('background')}
                    {part('words')}
                </div>
            </div>

            {part('plans')}

            <Panel title="Photos and signature">
                <div className="grid gap-6">
                    <ChoiceField
                        name="photo_privacy"
                        label="Who may see their photos? They add them later themselves."
                        options={options.photo_privacy}
                        optionHints={privacyHints}
                        columns={3}
                        value={data.photo_privacy}
                        onChange={answer('photo_privacy')}
                        error={errors.photo_privacy}
                    />
                    <div>
                        <label className="flex items-start gap-3">
                            <Checkbox id="consent" name="consent" className="mt-0.5 shrink-0" checked={data.consent} onChange={(event) => answer('consent')(event.target.checked)} />
                            <span>The person signed and dated the form themselves. By that they agree to the terms, and to their answers about faith and ethnicity being used.</span>
                        </label>
                        <InputError message={errors.consent} className="mt-2" />
                    </div>
                    <div className="flex flex-wrap items-center gap-5">
                        <PrimaryButton disabled={processing}>Register this person</PrimaryButton>
                        <Link href={route('admin.leaflets.index')} className="link-underline text-primary">
                            Cancel
                        </Link>
                    </div>
                </div>
            </Panel>
        </form>
    );
}

export default function PaperRegistration({ status, ...props }) {
    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Enter a paper form</h1>
                    <p>Leave out what is not on the form. The person can answer it online later.</p>
                </>
            }
            art={<Art icon={ClipboardDocumentListIcon} couple />}
        >
            <Head title="Enter a paper form" />
            {/* A new form after each person. */}
            <Form key={status ?? 'first'} {...props} />
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
