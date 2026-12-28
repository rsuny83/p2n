import Art from '@/Components/Art';
import Panel from '@/Components/Panel';
import ProfileArch from '@/Components/ProfileArch';
import Toggle from '@/Components/Toggle';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Cog6ToothIcon } from '@heroicons/react/24/outline';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

/** One setting: what it is on the left, its value or control on the right. */
function Row({ title, hint, children }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 border-t border-line py-5 first:border-0 first:pt-0 last:pb-0">
            <div>
                <h3 className="font-sans font-semibold">{title}</h3>
                {hint && <p className="mt-1 text-sm text-ink/70">{hint}</p>}
            </div>
            <div className="min-w-0 break-words">{children}</div>
        </div>
    );
}

export default function Edit({ mustVerifyEmail, status, profile }) {
    const { user, member } = usePage().props.auth;
    const [isEditing, setIsEditing] = useState(status === 'verification-link-sent');

    const choose = (choice) => router.patch(route('member-choices.update'), choice, { preserveScroll: true });

    const account = (
        <Panel
            title="Account"
            action={
                <button type="button" aria-expanded={isEditing} onClick={() => setIsEditing(!isEditing)} className="link-underline text-primary">
                    {isEditing ? 'Close' : 'Edit'}
                </button>
            }
        >
            {isEditing ? (
                <div className="rise grid gap-8 lg:grid-cols-2">
                    <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} />
                    <UpdatePasswordForm />
                </div>
            ) : (
                <div>
                    <Row title="Full name">{user.name}</Row>
                    <Row title="Email" hint={user.email_verified_at ? 'Confirmed' : 'Not confirmed yet'}>
                        {user.email}
                    </Row>
                    <Row title="Password">••••••••••</Row>
                </div>
            )}
        </Panel>
    );

    const deletion = (
        <Panel>
            <DeleteUserForm />
        </Panel>
    );

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Settings</h1>
                    <p>Who sees you, and how you log in.</p>
                </>
            }
            art={<Art icon={Cog6ToothIcon} />}
        >
            <Head title="Settings" />

            <div className="page-body">
                <div className="page-columns">
                    {profile && (
                        <>
                            <div className="page-stack">
                                <Panel title="Profile">
                                    <div className="mb-5 flex items-center gap-5 border-b border-line pb-5">
                                        <ProfileArch gender={member.gender} photoUrl={member.photoUrl} className="h-20 w-15 shrink-0" />
                                        <div className="min-w-0 grow">
                                            <p className="truncate font-display text-xl font-semibold text-primary">{user.name}</p>
                                            <p className="text-sm">Other members see your first name only.</p>
                                        </div>
                                        <Link href={route('my-profile.show')} className="link-underline shrink-0 text-primary">
                                            My profile
                                        </Link>
                                    </div>
                                    <Toggle
                                        id="is_visible"
                                        label="Show my profile to other members"
                                        hint="Switch this off when you need a break or are talking to someone. Nothing is deleted."
                                        checked={profile.isVisible}
                                        onChange={(checked) => choose({ is_visible: checked })}
                                    />
                                    <div className="mt-5 border-t border-line pt-5">
                                        <Row title="Who may see my photos" hint="You can change this at any time.">
                                            <span className="me-5 font-semibold text-primary">{profile.photoPrivacy ?? 'Not chosen yet'}</span>
                                            <Link href={`${route('my-profile.edit')}#photos`} className="link-underline text-primary">
                                                Change
                                            </Link>
                                        </Row>
                                    </div>
                                </Panel>
                                {!isEditing && deletion}
                            </div>
                            <div className="page-stack">
                                <Panel title="Emails">
                                    <div className="grid gap-5">
                                        <Toggle
                                            id="email_interests"
                                            label="Interests"
                                            hint="When somebody is interested in you, or accepts your interest."
                                            checked={profile.emailInterests}
                                            onChange={(checked) => choose({ email_interests: checked })}
                                        />
                                        <Toggle
                                            id="email_messages"
                                            label="New messages"
                                            hint="One email until you have read them, not one for each."
                                            checked={profile.emailMessages}
                                            onChange={(checked) => choose({ email_messages: checked })}
                                        />
                                    </div>
                                </Panel>
                                {profile?.blocked.length > 0 && (
                                    <Panel title="Blocked members">
                                        {profile.blocked.map(({ id, firstName }) => (
                                            <Row key={id} title={firstName}>
                                                <button
                                                    type="button"
                                                    onClick={() => router.delete(route('blocks.destroy', id), { preserveScroll: true })}
                                                    className="link-underline text-primary"
                                                >
                                                    Unblock
                                                </button>
                                            </Row>
                                        ))}
                                    </Panel>
                                )}
                                {isEditing ? deletion : account}
                            </div>
                        </>
                    )}
                    {(isEditing || !profile) && <div className={isEditing ? 'lg:col-span-2' : 'grid'}>{account}</div>}
                    {!profile && <div className={isEditing ? 'lg:col-span-2' : 'grid'}>{deletion}</div>}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
