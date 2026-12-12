
import { useAuthStore } from "~/stores/auth";

export default defineNuxtPlugin(async () => {
    if (import.meta.server) {
        return;
    }

    const authStore = useAuthStore();

    try {
        await authStore.fetchUser();
    } catch {
        authStore.currentUser = null;
        authStore.isAuthenticated = false;
    }
});
