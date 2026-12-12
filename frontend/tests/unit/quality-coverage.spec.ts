import { beforeEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import { useState, navigateTo } from "#imports";
import { mount } from "@vue/test-utils";
import { createPinia, setActivePinia } from "pinia";

import BaseEmptyState from "~/components/BaseEmptyState.vue";
import BaseNotifications from "~/components/BaseNotifications.vue";
import BaseSkeleton from "~/components/BaseSkeleton.vue";

import { useAuthStore } from "~/stores/auth";
import { useNotification } from "~/composables/useNotification";
import { usePermission } from "~/composables/usePermission";
import { useToast } from "~/composables/useToast";
import { api } from "~/services/api";
import axios from "axios";

vi.mock("~/services/api", () => ({
    api: {
        post: vi.fn(),
        get: vi.fn(),
    },
}));

describe("Frontend quality coverage", () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();

        vi.spyOn(axios, "get").mockResolvedValue({ data: {} });
    });

    it("renders empty state default and custom messages", () => {
        expect(mount(BaseEmptyState).text()).toContain("No records found");
        expect(mount(BaseEmptyState, {
            props: { message: "No customers" },
        }).text()).toContain("No customers");
    });

    it("renders skeleton as hidden from assistive technology", () => {
        const wrapper = mount(BaseSkeleton);
        expect(wrapper.attributes("aria-hidden")).toBe("true");
        expect(wrapper.classes()).toContain("skeleton");
    });

    it("adds and clears notifications", () => {
        const { notifications, notify, clear } = useNotification();

        notify("Saved");
        expect(notifications.value).toEqual(["Saved"]);

        clear();
        expect(notifications.value).toEqual([]);
    });

    it("renders and clears notification component", async () => {
        const notifications = ref(["Saved"]);
        const clear = vi.fn(() => {
            notifications.value = [];
        });

        vi.spyOn(
            await import("~/composables/useNotification"),
            "useNotification",
        ).mockReturnValue({ notifications, notify: vi.fn(), clear });

        const wrapper = mount(BaseNotifications);
        expect(wrapper.text()).toContain("Saved");

        await wrapper.get("button").trigger("click");
        expect(clear).toHaveBeenCalled();
    });

    it("checks permissions against auth store", () => {
        const auth = useAuthStore();
        auth.permissions = ["policy.read"];

        const { can } = usePermission();
        expect(can("policy.read")).toBe(true);
        expect(can("policy.delete")).toBe(false);
    });

    it("exposes all toast methods", () => {
        const toast = useToast();
        const log = vi.spyOn(console, "log").mockImplementation(() => {});
        const error = vi.spyOn(console, "error").mockImplementation(() => {});
        const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

        toast.success("ok");
        toast.error("error");
        toast.validation("invalid");
        toast.business("business");
        toast.system("system");

        expect(log).toHaveBeenCalledWith("[SUCCESS] ok");
        expect(error).toHaveBeenCalledWith("[ERROR] error");
        expect(warn).toHaveBeenCalledWith("[VALIDATION] invalid");
        expect(warn).toHaveBeenCalledWith("[BUSINESS] business");
        expect(error).toHaveBeenCalledWith("[SYSTEM] system");

        log.mockRestore();
        error.mockRestore();
        warn.mockRestore();
    });

    it("logs in, stores token, and fetches user", async () => {
        vi.mocked(api.post).mockResolvedValueOnce({
            data: { token: "test-token" },
        } as never);
        vi.mocked(api.get).mockResolvedValueOnce({
            data: { user: { id: 1, email: "test@example.com" } },
        } as never);

        const auth = useAuthStore();
        await auth.login({ email: "test@example.com", password: "secret" });

        expect(api.post).toHaveBeenCalledWith("/auth/login", {
            email: "test@example.com",
            password: "secret",
        });
        expect(api.get).toHaveBeenCalledWith("/auth/me");
        expect(auth.currentUser?.id).toBe(1);
        expect(auth.isAuthenticated).toBe(true);
    });

    it("sets unauthenticated state when user is absent", async () => {
        vi.mocked(api.get).mockResolvedValueOnce({ data: { user: null } } as never);

        const auth = useAuthStore();
        await auth.fetchUser();

        expect(auth.currentUser).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
    });

    it("clears auth state and navigates to login even if logout request fails", async () => {
        const auth = useAuthStore();

        auth.currentUser = { id: 1 };
        auth.permissions = ["policy.read"];
        auth.tenant = { id: 1 };
        auth.isAuthenticated = true;

        vi.mocked(api.post).mockRejectedValueOnce(
            new Error("network failure"),
        );

        await expect(auth.logout()).rejects.toThrow("network failure");

        expect(auth.currentUser).toBeNull();
        expect(auth.permissions).toEqual([]);
        expect(auth.tenant).toBeNull();
        expect(auth.isAuthenticated).toBe(false);
        expect(navigateTo).toHaveBeenCalledWith("/login");
    });
});
