import { render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import AuthenticatedLayout from "../../../src/Framework/Inertia/resources/js/react/components/AuthenticatedLayout";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("account"),
);

describe("AuthenticatedLayout", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("lays out a page of the account with all it is given", () => {
    inertia.props = { statusType: "error" };

    render(
      <AuthenticatedLayout
        title="Account"
        description="Your details"
        status="Saved."
        statusType="success"
        wide
        footer="Need help?"
      >
        <p>Content</p>
      </AuthenticatedLayout>,
    );

    const heading = screen.getByRole("heading", { level: 1 });

    expect(heading.textContent).toBe("Account");
    expect(heading.closest(".w-full")?.classList.contains("max-w-2xl")).toBe(
      true,
    );
    expect(screen.getByText("Your details")).toBeTruthy();
    expect(screen.getByRole("status").textContent).toBe("Saved.");
    expect(screen.getByText("Content")).toBeTruthy();
    expect(screen.getByText("Need help?")).toBeTruthy();
  });

  it("has no footer when it is given none", () => {
    const { container } = render(
      <AuthenticatedLayout title="Account">
        <p>Content</p>
      </AuthenticatedLayout>,
    );

    expect(container.querySelector(".mt-4.text-center")).toBeNull();
  });
});
