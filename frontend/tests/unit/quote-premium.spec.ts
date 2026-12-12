import { beforeEach, describe, expect, it, vi } from "vitest";
import { mount, flushPromises } from "@vue/test-utils";
import { defineComponent, h } from "vue";

const { quoteGet } = vi.hoisted(() => ({
  quoteGet: vi.fn(),
}));

vi.mock("vue-router", () => ({
  useRoute: () => ({ params: { id: "123" } }),
}));

vi.mock("~/services/quote.service", () => ({
  quoteService: { get: quoteGet },
}));

vi.mock("~/components/BaseSkeleton.vue", () => ({
  default: defineComponent({
    setup: () => () => h("div", { "data-testid": "skeleton" }),
  }),
}));

vi.mock("~/components/BaseEmptyState.vue", () => ({
  default: defineComponent({
    props: ["message"],
    setup: (props) => () => h("div", props.message),
  }),
}));

import PremiumPage from "~/pages/quotes/[id]/premium.vue";

describe("Quote premium page", () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it("shows loading state while request is pending", () => {
    quoteGet.mockReturnValue(new Promise(() => {}));
    const wrapper = mount(PremiumPage);
    expect(wrapper.find('[data-testid="skeleton"]').exists()).toBe(true);
    expect(quoteGet).toHaveBeenCalledWith("123");
  });

  it("shows empty state when result is missing", async () => {
    quoteGet.mockResolvedValue({ data: null });
    const wrapper = mount(PremiumPage);
    await flushPromises();
    expect(wrapper.text()).toContain("Premium result not found");
  });

  it("renders the premium result when available", async () => {
    quoteGet.mockResolvedValue({ data: { premium: 1200 } });
    const wrapper = mount(PremiumPage);
    await flushPromises();
    expect(wrapper.text()).toContain("1200");
    expect(wrapper.find("pre").exists()).toBe(true);
  });
});
