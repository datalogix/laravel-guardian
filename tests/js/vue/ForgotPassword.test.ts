import { fireEvent, render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import ForgotPassword from "../../../src/Framework/Inertia/resources/js/vue/ForgotPassword.vue";
import { inertia, resetInertia } from "./fakeInertia";
import { renderOnVisit } from "./renderOnVisit";

vi.mock("@inertiajs/vue3", async () =>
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

  it("posts the identifier", async () => {
    render(ForgotPassword, { props });

    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.click(
      screen.getByRole("button", { name: "Send reset link" }),
    );

    expect(inertia.visits).toEqual([
      {
        url: "/forgot-password",
        data: { identifier: "ana@example.com" },
      },
    ]);
  });

  it("focuses the identifier", async () => {
    await renderOnVisit(ForgotPassword, props);

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });

  it("shows the description the fortress gives", () => {
    render(ForgotPassword, { props });

    expect(
      screen.getByText("Enter your email to receive a password reset link"),
    ).toBeTruthy();
  });

  it("focuses the first error when refused", async () => {
    inertia.respond = (form, options) => {
      form.errors = { identifier: "Too many attempts." };
      options.onError?.(form.errors);
      options.onFinish?.();
    };

    render(ForgotPassword, { props });

    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.click(
      screen.getByRole("button", { name: "Send reset link" }),
    );
    await nextTick();

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
    expect(screen.getByRole("alert").textContent).toBe("Too many attempts.");
  });

  it("links to the login page only when it is on", () => {
    render(ForgotPassword, { props: { ...props, loginUrl: null } });

    // A link with no href has no link role: look for its text.
    expect(screen.queryByText("Log in")).toBeNull();

    render(ForgotPassword, { props });

    expect(
      screen.getByRole("link", { name: "Log in" }).getAttribute("href"),
    ).toBe("/login");
  });
});
