
import axios from "axios";
import { navigateTo } from "#imports";
import { useToast } from "~/composables/useToast";

export const api = axios.create({
    baseURL: "/api/v1",
    withCredentials: true,
    withXSRFToken: true,
});

api.interceptors.request.use((config) => {
    config.headers["X-Correlation-ID"] = crypto.randomUUID();
    return config;
});

api.interceptors.response.use(
    (response) => response,
    async (error) => {
        const status = error.response?.status;
        const url = error.config?.url ?? "";
        const toast = useToast();

        if (status === 401) {
            const isAuthEndpoint =
                url.includes("/auth/login") ||
                url.includes("/auth/me");

            if (!isAuthEndpoint) {
                await navigateTo("/login");
                toast.system("Authentication required");
            }
        } else if (status === 403) {
            toast.business("You do not have permission for this action");
        } else if (status === 422) {
            toast.validation("Please check the submitted data");
        } else if (status >= 500 || !status) {
            toast.system("An unexpected system error occurred");
        }

        return Promise.reject(error);
    },
);
