import Art from '@/Components/Art';
import ChipGroup from '@/Components/ChipGroup';
import EmptyState from '@/Components/EmptyState';
import Field from '@/Components/Field';
import MembershipNote from '@/Components/MembershipNote';
import MemberCard from '@/Components/MemberCard';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import RangeField from '@/Components/RangeField';
import SelectInput from '@/Components/SelectInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Dialog, DialogBackdrop, DialogPanel, DialogTitle } from '@headlessui/react';
import { AdjustmentsHorizontalIcon, ArrowsUpDownIcon, CakeIcon, MagnifyingGlassIcon, MapPinIcon, XMarkIcon } from '@heroicons/react/24/outline';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function Index({ status, members, filters: initialFilters, sort: initialSort, isLimited, preferences, ages: [minimumAge, maximumAge], cities, choices }) {
    const opensWishes = new URLSearchParams(window.location.search).has('wishes');
    const [filters, setFilters] = useState(opensWishes ? (preferences ?? {}) : initialFilters);
    const [sort, setSort] = useState(initialSort);
    const [panelOpen, setPanelOpen] = useState(opensWishes);
    const [loading, setLoading] = useState(false);
    const [saved, setSaved] = useState(false);
    const firstRender = useRef(true);

    // Search while the member is still choosing, a moment after the last change.
    useEffect(() => {
        if (firstRender.current && !opensWishes) {
            firstRender.current = false;
            return;
        }

        firstRender.current = false;
        setSaved(false);

        const timer = setTimeout(() => {
            router.get(route('members.index'), sort === 'newest' ? { ...filters, sort } : filters, {
                only: ['members', 'filters', 'sort'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            });
        }, 300);

        return () => clearTimeout(timer);
    }, [filters, sort]);

    // The profile page leads back to this same search.
    useEffect(() => sessionStorage.setItem('last-search', window.location.search), [members]);

    const change = (changes) =>
        setFilters((current) =>
            Object.fromEntries(Object.entries({ ...current, ...changes }).filter(([, value]) => value !== null && value !== '' && value?.length !== 0)),
        );

    const changeAges = (from, to) =>
        change({ age_from: from === minimumAge ? null : from, age_to: to === maximumAge ? null : to });

    // Without a membership the search ignores these answers, so start from the saved wishes instead of losing them.
    const openPanel = () => {
        if (isLimited) {
            setFilters((current) => ({ ...preferences, ...current }));
        }

        setPanelOpen(true);
    };

    const saveWishes = () =>
        router.put(route('match-preferences.update'), filters, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => setSaved(true),
        });

    const chosen = isLimited ? [] : Object.entries(choices).flatMap(([question, { options }]) =>
        (filters[question] ?? []).map((answer) => ({ question, answer, text: options[answer] })),
    );
    const towns = filters.location && !cities.includes(filters.location) ? [filters.location, ...cities] : cities;
    const hasFilters = Object.keys(filters).length > 0;

    return (
        <AuthenticatedLayout
            header={
                <>
                    <h1>Find a match</h1>
                    <p>The score counts both sides: what you look for, and what they look for.</p>
                </>
            }
            art={<Art icon={MagnifyingGlassIcon} couple />}
        >
            <Head title="Find a match" />

            <div className="page-body">
                {status && (
                    <p role="status" className="notice">
                        {status}
                    </p>
                )}
                <div className={`panel grid items-end gap-5 sm:grid-cols-2 ${isLimited ? 'xl:grid-cols-[1.3fr_1.2fr_auto]' : 'xl:grid-cols-[1.3fr_1.2fr_1fr_auto]'}`}>
                    <RangeField
                        label="Aged between"
                        icon={CakeIcon}
                        min={minimumAge}
                        max={maximumAge}
                        low={filters.age_from ?? minimumAge}
                        high={filters.age_to ?? maximumAge}
                        onChange={changeAges}
                    />
                    <Field
                        as={SelectInput}
                        id="location"
                        label="Living in or near"
                        icon={MapPinIcon}
                        data-create
                        data-search="Search or type a town"
                        value={filters.location ?? ''}
                        onChange={(location) => change({ location })}
                    >
                        <option value="">Anywhere in the UK</option>
                        {towns.map((town) => (
                            <option key={town} value={town}>
                                {town}
                            </option>
                        ))}
                    </Field>
                    {!isLimited && <Field as={SelectInput} id="sort" label="Show first" icon={ArrowsUpDownIcon} value={sort} onChange={setSort}>
                        <option value="match">Best matches</option>
                        <option value="newest">Newest members</option>
                    </Field>}
                    <button type="button" onClick={openPanel} className="lift btn-primary">
                        <AdjustmentsHorizontalIcon className="size-5" aria-hidden="true" />
                        {isLimited ? 'My wishes' : 'More filters'}
                    </button>
                </div>

                <div className="flex flex-wrap items-center gap-2.5">
                    <p role="status" className="me-3 font-display text-xl font-semibold text-primary">
                        {members.total === 1 ? '1 person' : `${members.total} people`}
                    </p>
                    {filters.keyword && (
                        <button type="button" onClick={() => change({ keyword: null })} aria-label={`Remove search: ${filters.keyword}`} className="chip bg-surface-alt">
                            “{filters.keyword}”
                            <XMarkIcon className="size-4" aria-hidden="true" />
                        </button>
                    )}
                    {chosen.map(({ question, answer, text }) => (
                        <button
                            key={question + answer}
                            type="button"
                            onClick={() => change({ [question]: filters[question].filter((value) => value !== answer) })}
                            aria-label={`Remove filter: ${text}`}
                            className="chip bg-surface-alt"
                        >
                            {text}
                            <XMarkIcon className="size-4" aria-hidden="true" />
                        </button>
                    ))}
                    {preferences && !hasFilters && !isLimited && (
                        <button type="button" onClick={() => setFilters(preferences)} className="link-underline text-primary">
                            Only show people who meet my wishes
                        </button>
                    )}
                    {hasFilters && (
                        <button type="button" onClick={() => setFilters({})} className="link-underline text-primary">
                            Clear all
                        </button>
                    )}
                </div>

                {isLimited && <MembershipNote>A membership shows your best matches first and filters by practice, education, family and more.</MembershipNote>}

                {members.data.length > 0 ? (
                    <div className={`grid grid-cols-2 gap-3 transition-opacity md:grid-cols-4 xl:grid-cols-6 ${loading ? 'opacity-50' : ''}`}>
                        {members.data.map((member) => (
                            <MemberCard key={member.id} member={member} />
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        icon={MagnifyingGlassIcon}
                        couple
                        title="Nobody fits all of this yet"
                        action={
                            hasFilters && (
                                <PrimaryButton type="button" onClick={() => setFilters({})}>
                                    Clear all filters
                                </PrimaryButton>
                            )
                        }
                    >
                        Try a wider age range or fewer filters. New members join and are reviewed all the time.
                    </EmptyState>
                )}

                <Pagination paginator={members} />
            </div>

            <Dialog open={panelOpen} onClose={setPanelOpen} className="relative z-50">
                <DialogBackdrop transition className="fixed inset-0 bg-primary-deep/50 transition duration-200 data-closed:opacity-0" />
                <DialogPanel
                    transition
                    className="fixed inset-y-0 end-0 flex w-full max-w-lg flex-col bg-surface text-ink shadow-2xl transition duration-200 ease-out data-closed:translate-x-full"
                >
                    <div className="flex items-center justify-between gap-4 bg-primary px-6 py-5 text-surface">
                        <DialogTitle className="font-display text-2xl font-semibold">Who are you looking for?</DialogTitle>
                        <button type="button" onClick={() => setPanelOpen(false)} aria-label="Close filters" className="grid size-10 place-items-center">
                            <XMarkIcon className="size-6" aria-hidden="true" />
                        </button>
                    </div>
                    <div className="grid grow content-start gap-7 overflow-y-auto p-6">
                        {Object.entries(choices).map(([question, { label, options }]) => (
                            <ChipGroup
                                key={question}
                                name={question}
                                label={label}
                                options={options}
                                values={filters[question]}
                                onChange={(answers) => change({ [question]: answers })}
                            />
                        ))}
                    </div>
                    <div className="border-t border-line bg-panel p-6">
                        <p className="mb-4 text-sm" role="status">
                            {saved
                                ? 'Saved. Your match scores now follow these wishes.'
                                : `Save them as your wishes, with the age and town you chose, and every match score follows them.${isLimited ? ' Filtering the search by them is part of the membership.' : ''}`}
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <PrimaryButton type="button" onClick={() => setPanelOpen(false)} className="grow">
                                Show {members.total === 1 ? '1 person' : `${members.total} people`}
                            </PrimaryButton>
                            <button type="button" onClick={saveWishes} disabled={saved} className="btn-outline grow">
                                {saved ? 'Saved' : 'Save as my wishes'}
                            </button>
                        </div>
                    </div>
                </DialogPanel>
            </Dialog>
        </AuthenticatedLayout>
    );
}
