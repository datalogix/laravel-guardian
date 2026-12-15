import { act, fireEvent, render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ForgotPassword from "../../../src/Framework/Inertia/resources/js/react/ForgotPassword";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("forgot-password"),
);

const props = {
  identifierField: {
    key: "email",
    label: "Email",
    type: "email" as const,
    inputmode: "email" as const,
  },
  description: "Enter your email to receive a password reset link",
  loginUrl: "/login",
  status: null,
  endpoints: { submit: "/forgot-password" },
};

describe("ForgotPassword", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("posts the identifier", () => {
    render(<ForgotPassword {...props} />);

    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Send reset link" }));

    expect(inertia.visits).toEqual([
      {
        url: "/forgot-password",
        data: { identifier: "ana@example.com" },
      },
    ]);
  });

  it("focuses the identifier", () => {
    render(<ForgotPassword {...props} />);

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });

  it("shows the description the fortress gives", () => {
    render(<ForgotPassword {...props} />);

    expect(
      screen.getByText("Enter your email to receive a password reset link"),
    ).toBeTruthy();
  });

  it("focuses the first error when refused", () => {
    inertia.respond = (form, options) => {
      const errors = { identifier: "Too many attempts." };

      form.setErrors(errors);
      options.onError?.(errors);
      options.onFinish?.();
    };

    render(<ForgotPassword {...props} />);

    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    screen.getByLabelText<HTMLInputElement>("Email").blur();
    act(() => {
      fireEvent.click(screen.getByRole("button", { name: "Send reset link" }));
    });

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
    expect(screen.getByRole("alert").textContent).toBe("Too many attempts.");
  });

  it("links to the login page only when it is on", () => {
    const { rerender } = render(<ForgotPassword {...props} loginUrl={null} />);

    // A link with no href has no link role: look for its text.
    expect(screen.queryByText("Log in")).toBeNull();

    rerender(<ForgotPassword {...props} />);

    expect(
      screen.getByRole("link", { name: "Log in" }).getAttribute("href"),
    ).toBe("/login");
  });
});
