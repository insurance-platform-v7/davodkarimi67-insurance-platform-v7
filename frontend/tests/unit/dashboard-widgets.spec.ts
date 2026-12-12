
import { describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";

import Dashboard from "~/pages/dashboard.vue";
import RevenueWidget from "~/components/RevenueWidget.vue";
import PolicyWidget from "~/components/PolicyWidget.vue";
import QuoteWidget from "~/components/QuoteWidget.vue";
import BaseSkeleton from "~/components/BaseSkeleton.vue";

vi.stubGlobal("definePageMeta", vi.fn());

describe("Dashboard", () => {
    it("renders the dashboard title and all widgets", () => {
        const wrapper = mount(Dashboard, {
            global: {
                components: {
                    BaseSkeleton,
                    RevenueWidget,
                    PolicyWidget,
                    QuoteWidget,
                },
            },
        });

        expect(wrapper.text()).toContain("Dashboard");
        expect(wrapper.text()).toContain("Revenue");
        expect(wrapper.text()).toContain("Policies");
        expect(wrapper.text()).toContain("Quotes");
    });
});

describe("RevenueWidget", () => {
    it("renders the supplied revenue", () => {
        const wrapper = mount(RevenueWidget, {
            props: { value: 125000 },
        });

        expect(wrapper.text()).toContain("Revenue");
        expect(wrapper.text()).toContain("125000");
    });

    it("defaults revenue to zero", () => {
        expect(mount(RevenueWidget).text()).toContain("0");
    });
});

describe("PolicyWidget", () => {
    it("renders the supplied policy count", () => {
        const wrapper = mount(PolicyWidget, {
            props: { value: 12 },
        });

        expect(wrapper.text()).toContain("Policies");
        expect(wrapper.text()).toContain("12");
    });

    it("defaults policy count to zero", () => {
        expect(mount(PolicyWidget).text()).toContain("0");
    });
});

describe("QuoteWidget", () => {
    it("renders the supplied quote count", () => {
        const wrapper = mount(QuoteWidget, {
            props: { value: 7 },
        });

        expect(wrapper.text()).toContain("Quotes");
        expect(wrapper.text()).toContain("7");
    });

    it("defaults quote count to zero", () => {
        expect(mount(QuoteWidget).text()).toContain("0");
    });
});
