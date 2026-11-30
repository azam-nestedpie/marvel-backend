import { ref } from 'vue';
import { api } from './api';

const options = ref(null);
let pending = null;

/**
 * Dropdown data (related records + enum labels), fetched once and shared.
 * Call refresh() after creating records that appear in dropdowns.
 */
export function useOptions() {
    async function load(force = false) {
        if (options.value && !force) {
            return options.value;
        }

        pending ??= api
            .get('/options')
            .then(({ data }) => {
                options.value = data.data;
                return options.value;
            })
            .finally(() => {
                pending = null;
            });

        return pending;
    }

    /**
     * Options for a select: an enum (`enum:post_status`) or a record list (`departments`).
     */
    function choices(source) {
        if (!options.value || !source) {
            return [];
        }

        if (source.startsWith('enum:')) {
            return options.value.enums[source.slice(5)] ?? [];
        }

        return (options.value[source] ?? []).map((item) => ({ value: item.id, label: item.name }));
    }

    /** Display label for a stored value (safe to destructure: no `this`). */
    function label(source, value) {
        return choices(source).find((choice) => String(choice.value) === String(value))?.label ?? value;
    }

    return {
        options,
        load,
        refresh: () => load(true),
        choices,
        label,
    };
}
