import ChipGroup from '@/Components/ChipGroup';
import ChoiceField from '@/Components/ChoiceField';
import Field from '@/Components/Field';
import HeightField from '@/Components/HeightField';
import PhotoUploader from '@/Components/PhotoUploader';
import SelectInput from '@/Components/SelectInput';
import {
    AcademicCapIcon,
    BookOpenIcon,
    BriefcaseIcon,
    ChatBubbleBottomCenterTextIcon,
    GlobeAltIcon,
    HeartIcon,
    IdentificationIcon,
    MapIcon,
    SparklesIcon,
    UserIcon,
} from '@heroicons/react/24/outline';

const maximumLength = 1000;
export const minimumLength = 50;

const openings = {
    about_me: ['My family is ', 'In my work I ', 'What matters most to me is ', 'On a free day I '],
    looking_for: ['I hope to marry someone who ', 'In our home I would like ', 'It is important to me that ', 'In five years I see us '],
};

/** The questions of one step. `answer(name)` returns the function that saves an answer in the form. */
export default function ProfileQuestions({ step, gender, data, answer, errors, options, heights, photos, maximumPhotos, privacyHints, marriageQuestions }) {
    const choice = (name, label, choices = options[name], extra = {}) => (
        <ChoiceField name={name} label={label} options={choices} value={data[name]} onChange={answer(name)} error={errors[name]} {...extra} />
    );

    const dropdown = (name, label, icon, choices = options[name], extra = {}) => (
        <Field as={SelectInput} id={name} label={label} icon={icon} value={data[name]} onChange={answer(name)} error={errors[name]} {...extra}>
            <option value="">Choose</option>
            {Object.entries(choices).map(([key, text]) => (
                <option key={key} value={key}>
                    {text}
                </option>
            ))}
        </Field>
    );

    const addOpening = (name, opening) => {
        const text = data[name].trimEnd();
        answer(name)((text ? `${text} ${opening}` : opening).slice(0, maximumLength));
        document.getElementById(name).focus();
    };

    const story = (name, label, icon, hint) => (
        <div>
            <Field
                id={name}
                label={label}
                icon={icon}
                multiline
                rows={6}
                maxLength={maximumLength}
                hint={hint}
                value={data[name]}
                onChange={(event) => answer(name)(event.target.value)}
                error={errors[name]}
            />
            <div className="mt-3 flex items-center gap-4 text-sm">
                <progress className="path-progress" value={data[name].length} max={maximumLength} aria-hidden="true" />
                <span className="shrink-0">
                    {data[name].length} / {maximumLength}
                </span>
            </div>
            <p className="mt-4 text-sm font-semibold">Not sure how to start? Tap one:</p>
            <div className="mt-2 flex flex-wrap gap-2">
                {openings[name].map((opening) => (
                    <button
                        key={opening}
                        type="button"
                        onClick={() => addOpening(name, opening)}
                        className="rounded-control border border-ink/15 px-3 py-1.5 text-sm transition hover:border-primary hover:bg-surface-alt"
                    >
                        {opening.trim()}…
                    </button>
                ))}
            </div>
        </div>
    );

    return (
        <div className="grid gap-7">
            {step === 'background' && (
                <>
                    {choice('marital_status', 'Have you been married before?')}
                    {choice('children', 'Do you have children?', options.children, { columns: 3 })}
                    <HeightField heights={heights} value={data.height_cm} onChange={answer('height_cm')} error={errors.height_cm} />
                    <div className="grid gap-7 sm:grid-cols-2">
                        {dropdown('ethnicity', 'Ethnic background', GlobeAltIcon)}
                        {dropdown('education', 'Highest education', AcademicCapIcon)}
                        <Field
                            id="occupation"
                            label="What do you do?"
                            icon={BriefcaseIcon}
                            placeholder="For example, primary school teacher"
                            maxLength={80}
                            value={data.occupation}
                            onChange={(event) => answer('occupation')(event.target.value)}
                            error={errors.occupation}
                        />
                        {dropdown('residency', 'Status in the UK (optional)', IdentificationIcon)}
                    </div>
                </>
            )}

            {step === 'faith' && (
                <>
                    {choice('religious_practice', 'How would you describe your practice?', options.religious_practice, { columns: 3 })}
                    {choice('prayer', 'How often do you pray?')}
                    {choice(
                        'hijab_or_beard',
                        gender === 'female' ? 'Do you wear hijab?' : 'Do you have a beard?',
                        options.hijab_or_beard[gender],
                    )}
                    <div className="grid gap-7 sm:grid-cols-2">
                        {dropdown('maslak', 'Maslak (optional)', BookOpenIcon)}
                        {dropdown('smoking', 'Do you smoke?', SparklesIcon)}
                    </div>
                    {dropdown('relocate', 'Would you move for marriage?', MapIcon)}
                </>
            )}

            {step === 'plans' && (
                <>
                    <p className="text-ink/80">Tap an answer, and tap it again to take it back. Approved members see your answers beside their own.</p>
                    <div className="grid grid-cols-[repeat(auto-fit,minmax(min(100%,24rem),1fr))] gap-x-8 gap-y-7">
                        {Object.entries(marriageQuestions).map(([name, label]) => (
                            <ChipGroup
                                key={name}
                                name={name}
                                label={label}
                                options={options[name]}
                                values={data[name] ? [data[name]] : []}
                                onChange={(values) => answer(name)(values.at(-1) ?? '')}
                            />
                        ))}
                    </div>
                </>
            )}

            {step === 'photos' && (
                <>
                    <PhotoUploader photos={photos} maximum={maximumPhotos} />
                    {choice('photo_privacy', 'Who may see your photos?', options.photo_privacy, { columns: 1, optionHints: privacyHints })}
                </>
            )}

            {step === 'words' && (
                <>
                    {story('about_me', 'About me', UserIcon, 'Your family, your work, what a normal week looks like.')}
                    {story('looking_for', 'Who I am looking for', HeartIcon, 'Character, values and plans matter more than a checklist.')}
                    <p className="flex gap-3 rounded-control bg-surface p-4">
                        <ChatBubbleBottomCenterTextIcon className="size-6 shrink-0 text-accent-dark" aria-hidden="true" />
                        Please leave out phone numbers and social accounts. Our team reads every profile before it goes live.
                    </p>
                </>
            )}
        </div>
    );
}
