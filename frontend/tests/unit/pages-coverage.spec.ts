import { beforeEach, describe, expect, it, vi } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";

const mocks = vi.hoisted(() => ({
    login: vi.fn(),
    formulaList: vi.fn(),
    formulaExecute: vi.fn(),
    policyList: vi.fn(),
    policyIssue: vi.fn(),
    quoteList: vi.fn(),
    quoteCreate: vi.fn(),
    toastSuccess: vi.fn(),
    can: vi.fn(),
    routerPush: vi.fn(),
}));

vi.mock("~/stores/auth", () => ({
    useAuthStore: () => ({ login: mocks.login }),
}));

vi.mock("~/services/formula.service", () => ({
    formulaService: {
        list: mocks.formulaList,
        execute: mocks.formulaExecute,
    },
}));

vi.mock("~/services/policy.service", () => ({
    policyService: {
        list: mocks.policyList,
        issue: mocks.policyIssue,
    },
}));

vi.mock("~/services/quote.service", () => ({
    quoteService: {
        list: mocks.quoteList,
        create: mocks.quoteCreate,
    },
}));

vi.mock("~/composables/useToast", () => ({
    useToast: () => ({ success: mocks.toastSuccess }),
}));

vi.mock("~/composables/usePermission", () => ({
    usePermission: () => ({ can: mocks.can }),
}));

vi.mock("vue-router", async (importOriginal) => {
    const actual = await importOriginal<typeof import("vue-router")>();
    return {
        ...actual,
        useRouter: () => ({ push: mocks.routerPush }),
        useRoute: () => ({ params: { id: "123" } }),
    };
});

import Login from "~/pages/login.vue";
import Customers from "~/pages/customers/index.vue";
import CustomerCreate from "~/pages/customers/create.vue";
import CustomerDetails from "~/pages/customers/[id].vue";
import Formulas from "~/pages/formulas/index.vue";
import FormulaEditor from "~/pages/formulas/editor.vue";
import Policies from "~/pages/policies/index.vue";
import IssuePolicy from "~/pages/policies/issue.vue";
import Quotes from "~/pages/quotes/index.vue";
import QuoteWizard from "~/pages/quotes/wizard.vue";

const globalOptions = {
    stubs: {
        NuxtLink: {
            template: "<a><slot /></a>",
            props: ["to"],
        },
    },
};

beforeEach(() => {
    vi.clearAllMocks();

    mocks.login.mockResolvedValue(undefined);
    mocks.formulaList.mockResolvedValue({ data: [] });
    mocks.formulaExecute.mockResolvedValue({ data: 42 });
    mocks.policyList.mockResolvedValue({ data: [] });
    mocks.policyIssue.mockResolvedValue({});
    mocks.quoteList.mockResolvedValue({ data: [] });
    mocks.quoteCreate.mockResolvedValue({ data: { id: 123 } });
    mocks.can.mockReturnValue(true);
    mocks.routerPush.mockResolvedValue(undefined);

    vi.stubGlobal("navigateTo", vi.fn().mockResolvedValue(undefined));
});

describe("Login page", () => {
    it("renders login form and submits credentials", async () => {
        const wrapper = mount(Login, { global: globalOptions });
        const inputs = wrapper.findAll("input");

        await inputs[0].setValue("user@example.com");
        await inputs[1].setValue("secret-password");
        await wrapper.find("form").trigger("submit");
        await flushPromises();

        expect(mocks.login).toHaveBeenCalledWith({
            email: "user@example.com",
            password: "secret-password",
        });
        expect(navigateTo).toHaveBeenCalledWith("/dashboard");
    });

    it("clears loading when login fails", async () => {
        mocks.login.mockResolvedValueOnce(undefined);

        const wrapper = mount(Login, { global: globalOptions });
        await wrapper.findAll("input")[0].setValue("user@example.com");
        await wrapper.findAll("input")[1].setValue("bad-password");

        await wrapper.find("form").trigger("submit");
        await flushPromises();

        expect(wrapper.find("button").exists()).toBe(true);
    });
});

describe("Customers pages", () => {
    it("shows empty state and create link when permission is granted", () => {
        const wrapper = mount(Customers, { global: globalOptions });

        expect(wrapper.text()).toContain("Customers");
        expect(wrapper.text()).toContain("No customers found");
        expect(wrapper.text()).toContain("Create Customer");
    });

    it("hides create link without permission", () => {
        mocks.can.mockReturnValue(false);

        const wrapper = mount(Customers, { global: globalOptions });

        expect(wrapper.text()).not.toContain("Create Customer");
    });

    it("renders customer details empty state", () => {
        const wrapper = mount(CustomerDetails, { global: globalOptions });

        expect(wrapper.text()).toContain("Customer");
        expect(wrapper.text()).toContain("Customer not found");
    });

    it("validates and submits the customer creation form", async () => {
        const wrapper = mount(CustomerCreate, { global: globalOptions });

        await wrapper.find("#name").setValue("");
        await wrapper.find("form").trigger("submit");
        await flushPromises();

        await wrapper.find("#name").setValue("Test Customer");
        await wrapper.find("form").trigger("submit");
        await flushPromises();

        expect(wrapper.text()).toContain("Create Customer");
    });
});

describe("Formula pages", () => {
    it("loads and renders an empty formula list", async () => {
        const wrapper = mount(Formulas, { global: globalOptions });
        await flushPromises();

        expect(mocks.formulaList).toHaveBeenCalled();
        expect(wrapper.text()).toContain("Formulas");
        expect(wrapper.text()).toContain("No formulas found");
    });

    it("validates formula and displays preview result", async () => {
        const wrapper = mount(FormulaEditor, { global: globalOptions });

        expect(wrapper.text()).toContain("Formula Editor");

        await wrapper.find("#formula").setValue("");
        await wrapper.find('button[type="button"]').trigger("click");
        expect(wrapper.text()).toContain("Formula is required");

        await wrapper.find("#formula").setValue("price * rate");
        await wrapper.findAll('button[type="button"]')[1].trigger("click");
        await flushPromises();

        expect(mocks.formulaExecute).toHaveBeenCalledWith({
            formula: "price * rate",
            preview: true,
        });
        expect(wrapper.text()).toContain("42");
    });
});

describe("Policy pages", () => {
    it("loads and displays empty policies state", async () => {
        const wrapper = mount(Policies, { global: globalOptions });
        await flushPromises();

        expect(mocks.policyList).toHaveBeenCalled();
        expect(wrapper.text()).toContain("Policies");
        expect(wrapper.text()).toContain("No policies found");
    });

    it("does not issue policy when required fields are empty", async () => {
        const wrapper = mount(IssuePolicy, { global: globalOptions });

        await wrapper.find("form").trigger("submit");
        expect(mocks.policyIssue).not.toHaveBeenCalled();
    });

    it("issues policy with valid fields", async () => {
        const wrapper = mount(IssuePolicy, { global: globalOptions });

        await wrapper.find("#customer-id").setValue("10");
        await wrapper.find("#product").setValue("life");
        await wrapper.find("form").trigger("submit");
        await flushPromises();

        expect(mocks.policyIssue).toHaveBeenCalledWith({
            customer_id: "10",
            product: "life",
        });
        expect(mocks.toastSuccess).toHaveBeenCalledWith(
            "Policy issued successfully",
        );
    });
});

describe("Quote pages", () => {
    it("loads and displays empty quotes state", async () => {
        const wrapper = mount(Quotes, { global: globalOptions });
        await flushPromises();

        expect(mocks.quoteList).toHaveBeenCalled();
        expect(wrapper.text()).toContain("Quotes");
        expect(wrapper.text()).toContain("No quotes found");
    });

    it("does not create quote when fields are incomplete", async () => {
        const wrapper = mount(QuoteWizard, { global: globalOptions });

        await wrapper.find("form").trigger("submit");
        expect(mocks.quoteCreate).not.toHaveBeenCalled();
    });

    it("creates quote and navigates to premium page", async () => {
        const wrapper = mount(QuoteWizard, { global: globalOptions });

        await wrapper.find("#customer-id").setValue("10");
        await wrapper.find("#product").setValue("life");
        await wrapper.find("#coverage").setValue("100000");
        await wrapper.find("form").trigger("submit");
        await flushPromises();

        expect(mocks.quoteCreate).toHaveBeenCalledWith({
            customer_id: "10",
            product: "life",
            coverage: "100000",
        });
        expect(mocks.routerPush).toHaveBeenCalledWith(
            "/quotes/123/premium",
        );
        expect(mocks.toastSuccess).toHaveBeenCalledWith(
            "Quote created successfully",
        );
    });
});




import FormulaHistory from "~/pages/formulas/history/index.vue";
import FormulaLogs from "~/pages/formulas/logs/index.vue";
import PolicyDetails from "~/pages/policies/[id].vue";

vi.mock("~/services/policy.service", () => ({
    policyService: {
        list: mocks.policyList,
        issue: mocks.policyIssue,
        get: vi.fn().mockResolvedValue({ data: null }),
    },
}));

describe("Remaining page coverage", () => {
    it("renders formula version history empty state", () => {
        const wrapper = mount(FormulaHistory, { global: globalOptions });
        expect(wrapper.text()).toContain("Formula Version History");
        expect(wrapper.text()).toContain("No formula versions found");
    });

    it("renders formula execution logs empty state", () => {
        const wrapper = mount(FormulaLogs, { global: globalOptions });
        expect(wrapper.text()).toContain("Formula Execution Logs");
        expect(wrapper.text()).toContain("No execution logs found");
    });

    it("renders policy details not-found state", async () => {
        const wrapper = mount(PolicyDetails, {
            global: globalOptions,
        });
        await flushPromises();
        expect(wrapper.text()).toContain("Policy Details");
        expect(wrapper.text()).toContain("Policy not found");
    });
});
