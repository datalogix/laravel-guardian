import { fireEvent, render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import Checkbox from "../../../src/Framework/Inertia/resources/js/vue/components/Checkbox.vue";

describe("Checkbox", () => {
  it("updates its model", async () => {
    const updates: boolean[] = [];

    render(Checkbox, {
      props: {
        name: "remember",
        modelValue: false,
        "onUpdate:modelValue": (value: boolean) => updates.push(value),
      },
      slots: { default: "Remember me" },
    });

    await fireEvent.click(screen.getByLabelText("Remember me"));

    expect(updates).toEqual([true]);
  });

  it("links its error to the input", () => {
    render(Checkbox, {
      props: {
        name: "terms",
        modelValue: false,
        error: "Accept the terms.",
      },
      slots: { default: "I accept" },
    });

    const input = screen.getByLabelText("I accept");

    expect(input.getAttribute("aria-invalid")).toBe("true");
    expect(input.getAttribute("aria-describedby")).toBe("terms-error");
    expect(screen.getByRole("alert").id).toBe("terms-error");
  });

  it("has no error attributes without an error", () => {
    render(Checkbox, {
      props: { name: "terms", modelValue: false },
      slots: { default: "I accept" },
    });

    const input = screen.getByLabelText("I accept");

    expect(input.hasAttribute("aria-invalid")).toBe(false);
    expect(input.hasAttribute("aria-describedby")).toBe(false);
  });

  it("takes an id of its own, which the label and the error follow", () => {
    render(Checkbox, {
      props: {
        name: "terms",
        id: "register-terms",
        modelValue: false,
        error: "Accept the terms.",
      },
      slots: { default: "I accept" },
    });

    const input = screen.getByLabelText("I accept");

    expect(input.id).toBe("register-terms");
    expect(input.getAttribute("aria-describedby")).toBe("register-terms-error");
    expect(screen.getByRole("alert").id).toBe("register-terms-error");
  });

  it("reads the description of the caller after the error", () => {
    render(Checkbox, {
      props: { name: "terms", modelValue: false, error: "Accept the terms." },
      attrs: { "aria-describedby": "hint" },
      slots: { default: "I accept" },
    });

    expect(
      screen.getByLabelText("I accept").getAttribute("aria-describedby"),
    ).toBe("terms-error hint");
  });

  it("gives the other attributes to the input, not to its wrapper", () => {
    const { container } = render(Checkbox, {
      props: { name: "terms", modelValue: false },
      attrs: { required: true },
    });

    expect(screen.getByRole("checkbox").hasAttribute("required")).toBe(true);
    expect(container.firstElementChild?.hasAttribute("required")).toBe(false);
  });
});
