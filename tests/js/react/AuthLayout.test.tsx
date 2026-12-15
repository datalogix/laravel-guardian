import { render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import AuthLayout from "../../../src/Framework/Inertia/resources/js/react/components/AuthLayout";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("login"),
);

// The slots folder of an application is not there: each slot shows its place.
vi.mock(
  "../../../src/Framework/Inertia/resources/js/react/components/GuardianSlot",
  () => ({
    default: ({ place }: { place: string }) => <p data-place={place} />,
  }),
);

function places(container: Element): (string | null)[] {
  return [...container.querySelectorAll("[data-place]")].map((element) =>
    element.getAttribute("data-place"),
  );
}

describe("AuthLayout", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("shows the title, in the page and in the head, and the description", () => {
    const { container } = render(
      <AuthLayout title="Log in" description="Enter your details">
        <form />
      </AuthLayout>,
    );

    expect(screen.getByRole("heading", { level: 1 }).textContent).toBe(
      "Log in",
    );
    expect(
      container
        .querySelector("[data-head-title]")
        ?.getAttribute("data-head-title"),
    ).toBe("Log in");
    expect(screen.getByText("Enter your details")).toBeTruthy();
  });

  it("has no description paragraph without a description", () => {
    render(
      <AuthLayout title="Log in">
        <form />
      </AuthLayout>,
    );

    expect(
      screen.getByRole("heading", { level: 1 }).nextElementSibling,
    ).toBeNull();
  });

  it("tells the status in the live region that is always there", () => {
    const { rerender } = render(
      <AuthLayout title="Log in" status={null}>
        <form />
      </AuthLayout>,
    );

    expect(screen.getByRole("status").textContent).toBe("");

    rerender(
      <AuthLayout title="Log in" status="Your password has been reset.">
        <form />
      </AuthLayout>,
    );

    expect(screen.getAllByRole("status")).toHaveLength(1);
    expect(screen.getByRole("status").textContent).toBe(
      "Your password has been reset.",
    );
  });

  it("tells a status of the danger type as an alert, with the type of the page by default", () => {
    inertia.props = { statusType: "error" };

    render(
      <AuthLayout title="Log in" status="Your account is locked.">
        <form />
      </AuthLayout>,
    );

    expect(screen.queryByRole("status")).toBeNull();
    expect(screen.getAllByRole("alert")).toHaveLength(1);
    expect(screen.getByRole("alert").textContent).toBe(
      "Your account is locked.",
    );
  });

  it("tells a status with the type it is given over that of the page", () => {
    inertia.props = { statusType: "error" };

    render(
      <AuthLayout title="Log in" status="Link sent." statusType="success">
        <form />
      </AuthLayout>,
    );

    expect(screen.queryByRole("alert")).toBeNull();
    expect(screen.getByRole("status").textContent).toBe("Link sent.");
  });

  it("tells a status given with no type as a success, whatever the type of the page", () => {
    inertia.props = { statusType: "error" };

    render(
      <AuthLayout title="Log in" status="Link sent." statusType={null}>
        <form />
      </AuthLayout>,
    );

    expect(screen.queryByRole("alert")).toBeNull();
    expect(screen.getByRole("status").textContent).toBe("Link sent.");
  });

  it("puts the slots of the page around its content", () => {
    const { container } = render(
      <AuthLayout title="Log in">
        <p data-place="content" />
      </AuthLayout>,
    );

    expect(places(container)).toEqual([
      "login.top",
      "login.before",
      "content",
      "login.after",
    ]);
  });

  it("has no slots outside a Guardian page", () => {
    inertia.props = { guardianPage: undefined };

    const { container } = render(
      <AuthLayout title="Account">
        <form />
      </AuthLayout>,
    );

    expect(places(container)).toEqual([]);
  });

  it("shows the footer only when it is given", () => {
    const { rerender } = render(
      <AuthLayout title="Log in">
        <form />
      </AuthLayout>,
    );

    expect(screen.queryByText("Need help?")).toBeNull();
    expect(document.querySelector(".mt-4.text-center")).toBeNull();

    rerender(
      <AuthLayout title="Log in" footer="Need help?">
        <form />
      </AuthLayout>,
    );

    expect(screen.getByText("Need help?")).toBeTruthy();
  });

  it("is narrow unless it is wide", () => {
    const { rerender } = render(
      <AuthLayout title="Log in">
        <form />
      </AuthLayout>,
    );

    const width = () =>
      screen.getByRole("heading", { level: 1 }).closest(".w-full")?.classList;

    expect(width()?.contains("max-w-sm")).toBe(true);

    rerender(
      <AuthLayout title="Log in" wide>
        <form />
      </AuthLayout>,
    );

    expect(width()?.contains("max-w-2xl")).toBe(true);
    expect(width()?.contains("max-w-sm")).toBe(false);
  });
});
