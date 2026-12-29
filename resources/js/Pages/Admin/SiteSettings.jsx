import Art from '@/Components/Art';
import Field from '@/Components/Field';
import { factorIcons } from '@/Components/FitBars';
import InputError from '@/Components/InputError';
import Panel from '@/Components/Panel';
import PrimaryButton from '@/Components/PrimaryButton';
import Section from '@/Components/Section';
import SliderField from '@/Components/SliderField';
import Toggle from '@/Components/Toggle';
import Toast from '@/Components/Toast';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { useShowFirstError } from '@/useShowFirstError';
import { AdjustmentsHorizontalIcon, HeartIcon, PhotoIcon, SparklesIcon } from '@heroicons/react/24/outline';
import { Head, useForm } from '@inertiajs/react';

export default function SiteSettings({ settings, factors, status }) {
    const { data, setData, put, processing, errors } = useForm(settings);
    useShowFirstError(errors);

    const totalWeight = Object.values(data.match_weights).reduce((sum, weight) => sum + weight, 0);
    const shareOf = (factor) => (totalWeight ? `${Math.round((data.match_weights[factor] / totalWeight) * 100)}%` : '0%');

    const save = (event) => {
        event.preventDefault();
        put(route('admin.site-settings.update'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Site rules</h1>
                    <p className="mt-1">Changes work straight away for everyone.</p>
                </>
            }
            art={<Art icon={AdjustmentsHorizontalIcon} />}
        >
            <Head title="Site rules" />

            <form onSubmit={save} className="page-body">
                <div className="page-columns">
                    <div className="page-stack">
                        <Section title="Search engines">
                            <div className="sm:col-span-2">
                                <Toggle
                                    id="allow_search_engines"
                                    label="Google may show this site"
                                    hint="Switch this on when the site goes live on its own address. Members and their profiles are never listed."
                                    checked={data.allow_search_engines}
                                    onChange={(checked) => setData('allow_search_engines', checked)}
                                />
                            </div>
                        </Section>
                        <Section title="Joining">
                            <div className="sm:col-span-2">
                                <Toggle
                                    id="require_identity_check"
                                    label="New members must show who they are"
                                    hint="A photo ID or a selfie with a code. You can approve a profile only after you accepted it. The picture is deleted as soon as you decide."
                                    checked={data.require_identity_check}
                                    onChange={(checked) => setData('require_identity_check', checked)}
                                />
                            </div>
                            <div className="border-t border-line pt-4 sm:col-span-2">
                                <Toggle
                                    id="require_email_verification"
                                    label="Members must confirm their email address"
                                    hint="When this is on, new members open the link in their email before they can use the dashboard."
                                    checked={data.require_email_verification}
                                    onChange={(checked) => setData('require_email_verification', checked)}
                                />
                                {!data.require_email_verification && (
                                    <p className="mt-4 rounded-control border border-danger/25 bg-danger/5 p-4 text-sm">
                                        Handy while you are building. Switch it on before the site goes live, or people can join with an address that is not theirs.
                                    </p>
                                )}
                            </div>
                        </Section>
                        <Section title="Limits">
                            <Field
                                id="maximum_photos"
                                type="number"
                                min="1"
                                max="10"
                                label="Photos per member"
                                icon={PhotoIcon}
                                hint="Between 1 and 10. Photos that are already there stay."
                                value={data.maximum_photos}
                                onChange={(event) => setData('maximum_photos', event.target.value)}
                                error={errors.maximum_photos}
                            />
                            <Field
                                id="interests_per_day"
                                type="number"
                                min="1"
                                max="100"
                                label="Interests per day"
                                icon={HeartIcon}
                                hint="How many one member can send. It stops mass sending."
                                value={data.interests_per_day}
                                onChange={(event) => setData('interests_per_day', event.target.value)}
                                error={errors.interests_per_day}
                            />
                        </Section>
                        <Section title="Emails to members">
                            <div className="grid gap-5 sm:col-span-2">
                                <Toggle
                                    id="email_interests"
                                    label="Email members about interests"
                                    hint="When somebody shows interest, and when an interest is accepted."
                                    checked={data.email_interests}
                                    onChange={(checked) => setData('email_interests', checked)}
                                />
                                <Toggle
                                    id="email_messages"
                                    label="Email members about new messages"
                                    hint="One email until the member has read them. The message itself is not in the email."
                                    checked={data.email_messages}
                                    onChange={(checked) => setData('email_messages', checked)}
                                />
                            </div>
                        </Section>
                        <Section title="Emails to the team">
                            <div className="sm:col-span-2">
                                <Toggle
                                    id="email_team"
                                    label="Email the team"
                                    hint="About new profiles, reports and paid memberships. The bell shows them always."
                                    checked={data.email_team}
                                    onChange={(checked) => setData('email_team', checked)}
                                />
                            </div>
                        </Section>
                    </div>
                    <Panel title="Match score">
                        <p className="-mt-2 mb-5">
                            Slide further right for the things that should count more. The number is the share of the whole score. At the far left it does not count.
                        </p>
                        <div className="grid gap-6 sm:grid-cols-2">
                            {Object.entries(factors).map(([factor, label]) => (
                                <SliderField
                                    key={factor}
                                    id={`weight-${factor}`}
                                    label={label}
                                    icon={factorIcons[factor]}
                                    max={10}
                                    value={data.match_weights[factor]}
                                    valueText={shareOf(factor)}
                                    onChange={(weight) => setData('match_weights', { ...data.match_weights, [factor]: weight })}
                                    error={errors[`match_weights.${factor}`]}
                                />
                            ))}
                            <div className="border-t border-line pt-6 sm:col-span-2">
                                <SliderField
                                    id="minimum_match_score"
                                    label="Suggest people on the dashboard from this score"
                                    icon={SparklesIcon}
                                    max={100}
                                    value={data.minimum_match_score}
                                    valueText={`${data.minimum_match_score}%`}
                                    onChange={(score) => setData('minimum_match_score', score)}
                                    error={errors.minimum_match_score}
                                />
                            </div>
                        </div>
                        <InputError message={errors.match_weights} className="mt-4" />
                    </Panel>
                </div>

                <div>
                    <PrimaryButton disabled={processing}>Save site rules</PrimaryButton>
                </div>
            </form>
            <Toast message={status} />
        </AuthenticatedLayout>
    );
}
