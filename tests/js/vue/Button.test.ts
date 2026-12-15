import { render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import Button from "../../../src/Framework/Inertia/resources/js/vue/components/Button.vue";

describe("Button", () => {
  it("is a plain button by default", () => {
    render(Button, { slots: { default: "Log in" } });

    const button = screen.getByRole("button", { name: "Log in" });

    expect(button.getAttribute("type")).toBe("button");
    expect(button.hasAttribute("disabled")).toBe(false);
  });

  it("is disabled while processing", () => {
    render(Button, {
      props: { type: "submit", processing: true },
      slots: { default: "Log in" },
    });

    const button = screen.getByRole("button", { name: "Log in" });

    expect(button.getAttribute("type")).toBe("submit");
    expect(button.hasAttribute("disabled")).toBe(true);
  });

  it("takes the full width when asked", () => {
    render(Button, { props: { full: true }, slots: { default: "Log in" } });

    expect(screen.getByRole("button").classList.contains("w-full")).toBe(true);
  });

  it("stays disabled while processing, whatever disabled says", () => {
    render(Button, {
      props: { processing: true, disabled: false },
      slots: { default: "Log in" },
    });

    expect(screen.getByRole("button").hasAttribute("disabled")).toBe(true);
  });

  it("is disabled by a bare disabled attribute", () => {
    render({
      components: { Button },
      template: "<Button disabled>Log in</Button>",
    });

    expect(screen.getByRole("button").hasAttribute("disabled")).toBe(true);
  });
});
