import { ref } from 'vue';

const isDark = ref(
    typeof document !== 'undefined' &&
        document.documentElement.classList.contains('dark'),
);

export function useTheme() {
    function toggleTheme(): void {
        isDark.value = !isDark.value;
        document.documentElement.classList.toggle('dark', isDark.value);

        try {
            localStorage.setItem(
                'libracore-theme',
                isDark.value ? 'dark' : 'light',
            );
        } catch {
            // Keep the current page's theme even if browser storage is unavailable.
        }
    }

    return { isDark, toggleTheme };
}
