import { onBeforeUnmount, watch, type WatchSource } from 'vue';

export function useDebouncedSearch(
    search: WatchSource<string>,
    onSearch: () => void,
    delay = 300,
): () => void {
    let timeoutId: ReturnType<typeof setTimeout> | undefined;

    function cancel(): void {
        if (timeoutId !== undefined) {
            clearTimeout(timeoutId);
            timeoutId = undefined;
        }
    }

    watch(
        search,
        () => {
            cancel();
            timeoutId = setTimeout(() => {
                timeoutId = undefined;
                onSearch();
            }, delay);
        },
        { flush: 'sync' },
    );

    onBeforeUnmount(cancel);

    return cancel;
}
