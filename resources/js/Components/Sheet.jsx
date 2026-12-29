import { Dialog, DialogBackdrop, DialogPanel, DialogTitle } from '@headlessui/react';

/** A dialog with an icon and a title. */
export default function Sheet({ open, onClose, icon: Icon, title, children }) {
    return (
        <Dialog open={open} onClose={onClose} className="relative z-50">
            <DialogBackdrop transition className="fixed inset-0 bg-primary-deep/60 transition duration-200 data-closed:opacity-0" />
            <div className="fixed inset-0 grid overflow-y-auto p-4 sm:place-items-center">
                <DialogPanel transition className="w-full max-w-lg self-end rounded-card sm:self-center bg-panel p-6 text-ink shadow-2xl transition duration-200 data-closed:translate-y-4 data-closed:opacity-0 sm:p-8">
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
