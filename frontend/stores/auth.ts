
import axios from "axios";
import { defineStore } from "pinia";
import { navigateTo } from "#imports";
import { api } from "~/services/api";

interface LoginCredentials {
    email: string;
    password: string;
}

interface AuthUser {
    id: number;
    [key: string]: unknown;
}

export const useAuthStore = defineStore("auth", {
    state: () => ({
        currentUser: null as AuthUser | null,
        permissions: [] as string[],
        tenant: null as unknown,
        isAuthenticated: false,
    }),

    actions: {
        async login(credentials: LoginCredentials) {
            await axios.get("/sanctum/csrf-cookie", {
                withCredentials: true,
            });

            await api.post("/auth/login", credentials);

            await this.fetchUser();
        },

        async fetchUser() {
            const response = await api.get("/auth/me");

            this.currentUser = response.data?.user ?? null;
            this.permissions = Array.isArray(response.data?.permissions)
                ? response.data.permissions
                : [];
            this.isAuthenticated = !!this.currentUser;
        },

        async logout() {
            try {
                await api.post("/auth/logout");
            } finally {
                this.currentUser = null;
                this.permissions = [];
                this.tenant = null;
                this.isAuthenticated = false;

                await navigateTo("/login");
            }
        },
    },
});
