import { fireEvent, render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import Login from "../../../src/Framework/Inertia/resources/js/vue/Login.vue";
import { inertia, resetInertia } from "./fakeInertia";
import { renderOnVisit } from "./renderOnVisit";

vi.mock("@inertiajs/vue3", async () =>
  (await import("./fakeInertia")).fakeInertia("login"),
);

const props = {
  identifierField: {
    key: "email",
    label: "Email",
    type: "email" as const,
    inputmode: "email" as const,
    autocomplete: "username",
  },
  forgotPasswordUrl: "/forgot-password",
  registerUrl: "/register",
  status: null,
  endpoints: { submit: "/login" },
};

describe("Login", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("posts the identifier, the password and remember", async () => {
    render(Login, { props });

    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.update(screen.getByLabelText("Password"), "secret");
    await fireEvent.click(screen.getByLabelText("Remember me"));
    await fireEvent.click(screen.getByRole("button", { name: "Log in" }));

    expect(inertia.visits).toEqual([
      {
        url: "/login",
        data: {
          identifier: "ana@example.com",
          password: "secret",
          remember: true,
        },
      },
    ]);
  });

  it("clears the password and focuses the first error when refused", async () => {
    inertia.respond = (form, options) => {
      form.errors = {
        identifier: "These credentials do not match our records.",
      };
      options.onError?.(form.errors);
      options.onFinish?.();
    };

    render(Login, { props });

    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.update(screen.getByLabelText("Password"), "secret");
    await fireEvent.click(screen.getByRole("button", { name: "Log in" }));
    await nextTick();

    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
    expect(
      screen.getByLabelText("Email").getAttribute("aria-describedby"),
    ).toBe("identifier-error");
  });

  it("links to the forgot password and register pages only when they are on", () => {
    render(Login, {
      props: { ...props, forgotPasswordUrl: null, registerUrl: null },
    });

    expect(screen.queryByText("Forgot your password?")).toBeNull();
    expect(screen.queryByText("Register")).toBeNull();
  });
  it("links to the forgot password and register pages when they are on", () => {
    render(Login, { props });

    expect(
      screen
        .getByRole("link", { name: "Forgot your password?" })
        .getAttribute("href"),
    ).toBe("/forgot-password");
    expect(
      screen.getByRole("link", { name: "Register" }).getAttribute("href"),
    ).toBe("/register");
  });

  it("focuses the identifier", async () => {
    await renderOnVisit(Login, props);

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });

  it("tells the status of the page", () => {
    render(Login, {
      props: { ...props, status: "Your password has been reset." },
    });

    expect(screen.getByRole("status").textContent).toBe(
      "Your password has been reset.",
    );
  });

  it("translates with the lines of the page", () => {
    inertia.props = {
      translations: { "Log in": "Entrar", Password: "Senha" },
    };

    render(Login, { props });

    expect(screen.getByRole("heading", { name: "Entrar" })).toBeTruthy();
    expect(screen.getByRole("button", { name: "Entrar" })).toBeTruthy();
    expect(screen.getByLabelText("Senha")).toBeTruthy();
  });
});
