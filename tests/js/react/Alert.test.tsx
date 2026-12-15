import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import Alert from "../../../src/Framework/Inertia/resources/js/react/components/Alert";

describe("Alert", () => {
  it("is a status, or an alert when it tells of a danger", () => {
    render(<Alert>Saved</Alert>);
    render(<Alert variant="danger">Expired</Alert>);

    expect(screen.getByRole("status").textContent).toBe("Saved");
    expect(screen.getByRole("alert").textContent).toBe("Expired");
  });

  it("is a status when it tells of a warning", () => {
    render(<Alert variant="warning">Check your details</Alert>);

    expect(screen.getByRole("status").classList.contains("bg-amber-50")).toBe(
      true,
    );
  });

  it("has no role in a live region that is already there", () => {
    const { container } = render(
      <Alert variant="danger" live={false}>
        Expired
      </Alert>,
    );

    expect(container.querySelector("[role]")).toBeNull();
  });

  it("gives the other attributes to its element, and adds the classes to its own", () => {
    render(
      <Alert variant="danger" tabIndex={-1} className="mb-4">
        Expired
      </Alert>,
    );

    const alert = screen.getByRole("alert");

    expect(alert.getAttribute("tabindex")).toBe("-1");
    expect(alert.classList.contains("mb-4")).toBe(true);
    expect(alert.classList.contains("bg-red-50")).toBe(true);
  });
});
