import { ref } from 'vue';

const STORAGE_KEY = 'marvel-admin-theme';

const isDark = ref(document.documentElement.classList.contains('dark'));

export function useTheme() {
    return {
        isDark,
        toggle() {
            isDark.value = !isDark.value;
            document.documentElement.classList.toggle('dark', isDark.value);

            try {
                localStorage.setItem(STORAGE_KEY, isDark.value ? 'dark' : 'light');
            } catch {
                // Storage unavailable (private mode): the choice lasts for this page only.
            }
        },
    };
}
