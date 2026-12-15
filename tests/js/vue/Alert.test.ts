import { render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import Alert from "../../../src/Framework/Inertia/resources/js/vue/components/Alert.vue";

describe("Alert", () => {
  it("is a status, or an alert when it tells of a danger", () => {
    render(Alert, { slots: { default: "Saved" } });
    render(Alert, {
      props: { variant: "danger" },
      slots: { default: "Expired" },
    });

    expect(screen.getByRole("status").textContent).toBe("Saved");
    expect(screen.getByRole("alert").textContent).toBe("Expired");
  });

  it("is a status when it tells of a warning", () => {
    render(Alert, {
      props: { variant: "warning" },
      slots: { default: "Check your details" },
    });

    expect(screen.getByRole("status").classList.contains("bg-amber-50")).toBe(
      true,
    );
  });

  it("has no role in a live region that is already there", () => {
    const { container } = render(Alert, {
      props: { variant: "danger", live: false },
      slots: { default: "Expired" },
    });

    expect(container.querySelector("[role]")).toBeNull();
  });

  it("gives the other attributes to its element, and adds the classes to its own", () => {
    render(Alert, {
      props: { variant: "danger" },
      attrs: { tabindex: -1, class: "mb-4" },
      slots: { default: "Expired" },
    });

    const alert = screen.getByRole("alert");

    expect(alert.getAttribute("tabindex")).toBe("-1");
    expect(alert.classList.contains("mb-4")).toBe(true);
    expect(alert.classList.contains("bg-red-50")).toBe(true);
  });
});
