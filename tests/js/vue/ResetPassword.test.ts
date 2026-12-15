import { fireEvent, render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import ResetPassword from "../../../src/Framework/Inertia/resources/js/vue/ResetPassword.vue";
import { inertia, resetInertia } from "./fakeInertia";
import { renderOnVisit } from "./renderOnVisit";

vi.mock("@inertiajs/vue3", async () =>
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

  it("posts the token and the identifier of the link", async () => {
    render(ResetPassword, { props });

    await fireEvent.update(screen.getByLabelText("New password"), "new-secret");
    await fireEvent.update(
      screen.getByLabelText("Confirm new password"),
      "new-secret",
    );
    await fireEvent.click(
      screen.getByRole("button", { name: "Reset password" }),
    );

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

  it("focuses the alert of a refused token, which has no field of its own", async () => {
    inertia.respond = (form, options) => {
      form.errors = { token: "This password reset token is invalid." };
      options.onError?.(form.errors);
      options.onFinish?.();
    };

    render(ResetPassword, { props });

    await fireEvent.update(screen.getByLabelText("New password"), "new-secret");
    await fireEvent.update(
      screen.getByLabelText("Confirm new password"),
      "new-secret",
    );
    await fireEvent.click(
      screen.getByRole("button", { name: "Reset password" }),
    );
    await nextTick();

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
  it("focuses the new password when the link brings the identifier", async () => {
    await renderOnVisit(ResetPassword, props);

    expect(document.activeElement).toBe(screen.getByLabelText("New password"));
  });

  it("focuses the identifier when the link brings none, and posts the one typed", async () => {
    await renderOnVisit(ResetPassword, { ...props, identifier: "" });

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));

    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.update(screen.getByLabelText("New password"), "new-secret");
    await fireEvent.update(
      screen.getByLabelText("Confirm new password"),
      "new-secret",
    );
    await fireEvent.click(
      screen.getByRole("button", { name: "Reset password" }),
    );

    expect(inertia.visits[0]?.data).toHaveProperty(
      "identifier",
      "ana@example.com",
    );
  });
});
