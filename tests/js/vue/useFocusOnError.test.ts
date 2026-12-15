import { fireEvent, render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import { defineComponent, h, nextTick } from "vue";
import { useFocusOnError } from "../../../src/Framework/Inertia/resources/js/vue/components/useFocusOnError";

const RefusedForm = defineComponent({
  setup() {
    const focusOnError = useFocusOnError();

    return () =>
      h("form", { ref: "formElement" }, [
        h("input", { "aria-label": "Name", "aria-invalid": "true" }),
        h("button", { type: "button", onClick: focusOnError }, "Refuse"),
      ]);
  },
});

describe("useFocusOnError", () => {
  it("focuses nothing until a submit is refused", () => {
    render(RefusedForm);

    expect(document.activeElement).toBe(document.body);
  });

  it("focuses the first error of its form, not of the page", async () => {
    render(
      defineComponent({
        setup: () => () => [
          h("input", { "aria-label": "Search", "aria-invalid": "true" }),
          h(RefusedForm),
        ],
      }),
    );

    await fireEvent.click(screen.getByRole("button", { name: "Refuse" }));
    await nextTick();

    expect(document.activeElement).toBe(screen.getByLabelText("Name"));
  });

  it("focuses the first error of the page when its ref is on no element", async () => {
    let focusOnError = () => {};
    render(
      defineComponent({
        setup() {
          focusOnError = useFocusOnError();

          return () =>
            h("input", { "aria-label": "Email", "aria-invalid": "true" });
        },
      }),
    );

    focusOnError();
    await nextTick();

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });
});
