import TomSelect from 'tom-select/dist/esm/tom-select.popular.js';

const searchFrom = 8;

/**
 * Turn a native select into the site's dropdown. Long lists get a search box,
 * and data-create lets people type an answer that is not in the list.
 */
export function enhanceSelect(select, settings = {}) {
    const isSearchable = select.options.length >= searchFrom;

    const picker = new TomSelect(select, {
        allowEmptyOption: true,
        copyClassesToDropdown: false,
        create: 'create' in select.dataset,
        maxOptions: null,
        plugins: isSearchable ? ['dropdown_input'] : [],
        ...(isSearchable ? {} : { controlInput: null }),
        render: {
            option_create: ({ input }, escape) => `<div class="create">Use “${escape(input)}”</div>`,
            no_results: () => '<div class="no-results">Nothing found</div>',
        },
        ...settings,
    });

    if (isSearchable) {
        picker.control_input.placeholder = select.dataset.search ?? 'Type to search';
        picker.control_input.setAttribute('aria-label', picker.control_input.placeholder);
    }

    return picker;
}
