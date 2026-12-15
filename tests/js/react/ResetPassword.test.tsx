import { act, fireEvent, render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ResetPassword from "../../../src/Framework/Inertia/resources/js/react/ResetPassword";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("reset-password"),
);

const props = {
  identifierField: {
    key: "email",
    label: "Email",
    type: "email" as const,
    inputmode: "email" as const,
  },
  token: "abc",
  identifier: "ana@example.com",
  status: null,
  endpoints: { submit: "/reset-password" },
};

describe("ResetPassword", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("posts the token and the identifier of the link", () => {
    render(<ResetPassword {...props} />);

    expect(document.activeElement).toBe(screen.getByLabelText("New password"));

    fireEvent.change(screen.getByLabelText("New password"), {
      target: { value: "new-secret" },
    });
    fireEvent.change(screen.getByLabelText("Confirm new password"), {
      target: { value: "new-secret" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Reset password" }));

    expect(inertia.visits).toEqual([
      {
        url: "/reset-password",
        data: {
          token: "abc",
          identifier: "ana@example.com",
          password: "new-secret",
          password_confirmation: "new-secret",
        },
      },
    ]);
  });

  it("focuses the alert of a refused token, which has no field of its own", () => {
    inertia.respond = (form, options) => {
      const errors = { token: "This password reset token is invalid." };

      form.setErrors(errors);
      options.onError?.(errors);
      options.onFinish?.();
    };

    render(<ResetPassword {...props} />);

    fireEvent.change(screen.getByLabelText("New password"), {
      target: { value: "new-secret" },
    });
    fireEvent.change(screen.getByLabelText("Confirm new password"), {
      target: { value: "new-secret" },
    });
    act(() => {
      fireEvent.click(screen.getByRole("button", { name: "Reset password" }));
    });

    const alert = screen.getByText("This password reset token is invalid.");

    expect(alert.getAttribute("role")).toBe("alert");
    expect(document.activeElement).toBe(alert);
    expect(screen.getByLabelText<HTMLInputElement>("New password").value).toBe(
      "",
    );
    expect(
      screen.getByLabelText<HTMLInputElement>("Confirm new password").value,
    ).toBe("");
  });

  it("focuses the new password when the link brings the identifier", () => {
    render(<ResetPassword {...props} />);

    expect(document.activeElement).toBe(screen.getByLabelText("New password"));
  });

  it("focuses the identifier when the link brings none, and posts the one typed", () => {
    render(<ResetPassword {...props} identifier="" />);

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));

    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    fireEvent.change(screen.getByLabelText("New password"), {
      target: { value: "new-secret" },
    });
    fireEvent.change(screen.getByLabelText("Confirm new password"), {
      target: { value: "new-secret" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Reset password" }));

    expect(inertia.visits[0]?.data).toHaveProperty(
      "identifier",
      "ana@example.com",
    );
  });
});
