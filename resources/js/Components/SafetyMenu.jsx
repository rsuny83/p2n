import Field from '@/Components/Field';
import InputError from '@/Components/InputError';
import { Dialog, DialogBackdrop, DialogPanel, DialogTitle, Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/react';
import { ChatBubbleBottomCenterTextIcon, EllipsisHorizontalIcon, FlagIcon, HandRaisedIcon, NoSymbolIcon } from '@heroicons/react/24/outline';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function Sheet({ open, onClose, icon: Icon, title, children }) {
    return (
        <Dialog open={open} onClose={onClose} className="relative z-50">
            <DialogBackdrop transition className="fixed inset-0 bg-primary-deep/60 transition duration-200 data-closed:opacity-0" />
            <div className="fixed inset-0 grid overflow-y-auto p-4 sm:place-items-center">
                <DialogPanel transition className="w-full max-w-lg self-end rounded-card bg-panel p-6 text-ink shadow-2xl transition duration-200 data-closed:translate-y-4 data-closed:opacity-0 sm:p-8">
                    <span className="grid size-14 place-items-center rounded-full bg-surface-alt text-accent-dark">
                        <Icon className="size-7" aria-hidden="true" />
                    </span>
                    <DialogTitle className="mt-4 font-display text-2xl font-semibold text-primary">{title}</DialogTitle>
                    {children}
                </DialogPanel>
            </div>
        </Dialog>
    );
}

/** Report, block, and ending a contact. */
export default function SafetyMenu({ member, reasons, isMutual = false, className = '' }) {
    const { id, firstName } = member;
    const [open, setOpen] = useState(null);
    const { data, setData, post, processing, errors, reset } = useForm({ reason: '', details: '' });
    const close = () => setOpen(null);

    const report = (event) => {
        event.preventDefault();
        post(route('reports.store', id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                close();
            },
        });
    };

    const items = [
        ['report', `Report ${firstName}`, FlagIcon],
        ['block', `Block ${firstName}`, NoSymbolIcon],
        isMutual && ['end', 'End this contact', HandRaisedIcon],
    ].filter(Boolean);

    return (
        <>
            <Menu as="div" className={`relative ${className}`}>
                <MenuButton aria-label={`More about ${firstName}`} className="grid size-11 place-items-center rounded-full border border-ink/15 bg-panel text-primary transition hover:border-primary">
                    <EllipsisHorizontalIcon className="size-6" aria-hidden="true" />
                </MenuButton>
                <MenuItems
                    anchor={{ to: 'bottom end', gap: 8 }}
                    transition
                    className="z-40 w-60 rounded-card border border-line bg-panel p-2 text-ink shadow-xl shadow-primary-deep/20 transition duration-150 focus:outline-none data-closed:opacity-0"
                >
                    {items.map(([key, label, Icon]) => (
                        <MenuItem key={key} as="button" type="button" onClick={() => setOpen(key)} className="user-menu-link w-full text-start">
                            <Icon className="size-5 text-accent-dark" aria-hidden="true" />
                            {label}
                        </MenuItem>
                    ))}
                </MenuItems>
            </Menu>

            <Sheet open={open === 'report'} onClose={close} icon={FlagIcon} title={`What is wrong with ${firstName}’s profile?`}>
                <form onSubmit={report} className="mt-5 grid gap-5">
                    <fieldset className="grid gap-2">
                        <legend className="sr-only">Reason</legend>
                        {Object.entries(reasons).map(([key, label]) => (
                            <label key={key} className="chip has-checked:font-semibold">
                                <input type="radio" name="reason" value={key} checked={data.reason === key} onChange={() => setData('reason', key)} className="sr-only" />
                                {label}
                            </label>
                        ))}
                    </fieldset>
                    <InputError message={errors.reason && 'Please choose a reason.'} />
                    <Field
                        id="details"
                        label="What happened? (optional)"
                        icon={ChatBubbleBottomCenterTextIcon}
                        multiline
                        rows={3}
                        maxLength={1000}
                        value={data.details}
                        onChange={(event) => setData('details', event.target.value)}
                        error={errors.details}
                    />
                    <p className="text-sm">Only our team reads this. {firstName} does not hear that it was you.</p>
                    <div className="flex flex-wrap gap-3">
                        <button disabled={processing} className="lift btn-primary">
                            Send report
                        </button>
                        <button type="button" onClick={close} className="btn-outline">
                            Cancel
                        </button>
                    </div>
                </form>
            </Sheet>

            <Sheet open={open === 'block'} onClose={close} icon={NoSymbolIcon} title={`Block ${firstName}?`}>
                <p className="mt-3">You no longer find each other, and you cannot write to each other. {firstName} gets no message about it. You can undo this in your settings.</p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <button type="button" onClick={() => router.post(route('blocks.store', id))} className="lift btn-primary">
                        Block {firstName}
                    </button>
                    <button type="button" onClick={close} className="btn-outline">
                        Cancel
                    </button>
                </div>
            </Sheet>

            <Sheet open={open === 'end'} onClose={close} icon={HandRaisedIcon} title={`End the contact with ${firstName}?`}>
                <p className="mt-3">Your conversation closes for both of you, and photos that opened through mutual interest are private again.</p>
                <div className="mt-6 flex flex-wrap gap-3">
                    <button type="button" onClick={() => router.delete(route('interests.destroy', id))} className="lift btn-primary">
                        End contact
                    </button>
                    <button type="button" onClick={close} className="btn-outline">
                        Keep it
                    </button>
                </div>
            </Sheet>
        </>
    );
}
