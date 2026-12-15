import { render } from "@testing-library/vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { computed, nextTick, reactive, ref } from "vue";
import GuardianSlot from "../../../src/Framework/Inertia/resources/js/vue/components/GuardianSlot.vue";

const page = ref({
  props: { slots: { "login.before": ["Missing", "Other"] } },
});

vi.mock("@inertiajs/vue3", () => ({
  usePage: () => reactive({ props: computed(() => page.value.props) }),
}));

describe("GuardianSlot", () => {
  beforeEach(() => {
    page.value = {
      props: { slots: { "login.before": ["Missing", "Other"] } },
    };
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("renders nothing for the components the slots folder does not have, and warns once", async () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    const { container, rerender } = render(GuardianSlot, {
      props: { place: "login.before" },
    });
    await rerender({ place: "login.before" });
    // A refused submit keeps the page component and gives it new props.
    page.value = {
      props: { slots: { "login.before": ["Missing", "Other"] } },
    };
    await nextTick();

    expect(container.querySelector("p, div *")).toBeNull();
    expect(warn).toHaveBeenCalledTimes(1);
    expect(warn).toHaveBeenCalledWith(
      "Guardian: the login.before slot has no component in ../slots for Missing, Other.",
    );
  });

  it("renders the components of the slots folder, the same one as often as it is named", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});
    page.value = { props: { slots: { "login.before": ["Promo", "Promo"] } } };

    const { getAllByText } = render(GuardianSlot, {
      props: { place: "login.before" },
    });

    expect(getAllByText("Promo")).toHaveLength(2);
    expect(warn).not.toHaveBeenCalled();
  });

  it("does not warn for a slot with no components", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    page.value = { props: { slots: { "login.before": [] } } };

    render(GuardianSlot, { props: { place: "login.before" } });
    render(GuardianSlot, { props: { place: "login.after" } });

    expect(warn).not.toHaveBeenCalled();
  });
});
