import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import BaseTable from "../../components/BaseTable.vue";

describe("BaseTable", () => {
    const rows = [
        { name: "Charlie", age: 30 },
        { name: "Alice", age: 25 },
        { name: "Bob", age: 28 },
    ];

    it("renders rows and column headers", () => {
        const wrapper = mount(BaseTable, {
            props: { rows, columns: ["name", "age"] },
        });

        expect(wrapper.text()).toContain("Charlie");
        expect(wrapper.text()).toContain("Alice");
        expect(wrapper.text()).toContain("Bob");
        expect(wrapper.findAll("thead th")).toHaveLength(2);
    });

    it("filters rows without case sensitivity", async () => {
        const wrapper = mount(BaseTable, {
            props: { rows, columns: ["name", "age"] },
        });

        await wrapper.get('input[type="search"]').setValue("ali");

        expect(wrapper.text()).toContain("Alice");
        expect(wrapper.text()).not.toContain("Charlie");
        expect(wrapper.text()).not.toContain("Bob");
    });

    it("sorts rows ascending and descending", async () => {
        const wrapper = mount(BaseTable, {
            props: { rows, columns: ["name", "age"] },
        });

        const nameButton = wrapper.findAll("thead button")[0];

        await nameButton.trigger("click");
        expect(wrapper.findAll("tbody tr").map(row => row.text())).toEqual([
            "Alice25", "Bob28", "Charlie30",
        ]);

        await nameButton.trigger("click");
        expect(wrapper.findAll("tbody tr").map(row => row.text())).toEqual([
            "Charlie30", "Bob28", "Alice25",
        ]);
    });

    it("paginates rows and disables navigation at boundaries", async () => {
        const wrapper = mount(BaseTable, {
            props: { rows, columns: ["name"], pageSize: 2 },
        });

        expect(wrapper.findAll("tbody tr")).toHaveLength(2);
        expect(wrapper.text()).toContain("Page 1 of 2");
        expect((wrapper.findAll("button").find(button => button.text() === "Previous")!.element as HTMLButtonElement).disabled).toBe(true);

        await wrapper.findAll("button").find(button => button.text() === "Next")!.trigger("click");

        expect(wrapper.text()).toContain("Page 2 of 2");
        expect(wrapper.findAll("tbody tr")).toHaveLength(1);
    });

    it("exports sorted rows as a CSV download", async () => {
        const createObjectURL = vi.fn(() => "blob:test");
        const revokeObjectURL = vi.fn();
        const click = vi.spyOn(HTMLAnchorElement.prototype, "click").mockImplementation(() => {});

        Object.defineProperty(URL, "createObjectURL", { configurable: true, value: createObjectURL });
        Object.defineProperty(URL, "revokeObjectURL", { configurable: true, value: revokeObjectURL });

        const wrapper = mount(BaseTable, {
            props: { rows, columns: ["name", "age"] },
        });

        await wrapper.get("button").trigger("click");

        expect(createObjectURL).toHaveBeenCalledOnce();
        expect(click).toHaveBeenCalledOnce();
        expect(revokeObjectURL).toHaveBeenCalledWith("blob:test");

        click.mockRestore();
    });
});
