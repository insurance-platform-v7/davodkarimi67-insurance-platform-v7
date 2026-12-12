import { vi } from "vitest";
import { ref } from "vue";

const cookies = new Map<string, ReturnType<typeof ref>>();

export function useCookie<T = string>(name: string) {
    if (!cookies.has(name)) {
        cookies.set(name, ref<T | null>(null));
    }

    return cookies.get(name)!;
}

const states = new Map<string, ReturnType<typeof ref>>();

export function useState<T>(key: string, init: () => T) {
    if (!states.has(key)) {
        states.set(key, ref(init()));
    }

    return states.get(key)!;
}

export const navigateTo = vi.fn(async (_path: string) => undefined);
