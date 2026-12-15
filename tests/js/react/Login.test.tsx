import { act, fireEvent, render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Login from "../../../src/Framework/Inertia/resources/js/react/Login";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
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

  it("posts the identifier, the password and remember", () => {
    render(<Login {...props} />);

    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    fireEvent.change(screen.getByLabelText("Password"), {
      target: { value: "secret" },
    });
    fireEvent.click(screen.getByLabelText("Remember me"));
    fireEvent.click(screen.getByRole("button", { name: "Log in" }));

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

  it("clears the password and focuses the first error when refused", () => {
    inertia.respond = (form, options) => {
      const errors = {
        identifier: "These credentials do not match our records.",
      };

      form.setErrors(errors);
      options.onError?.(errors);
      options.onFinish?.();
    };

    render(<Login {...props} />);

    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    fireEvent.change(screen.getByLabelText("Password"), {
      target: { value: "secret" },
    });
    // The identifier has the focus when the page opens: the user moves it to the password.
    screen.getByLabelText<HTMLInputElement>("Password").focus();
    act(() => {
      fireEvent.click(screen.getByRole("button", { name: "Log in" }));
    });

    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
    expect(
      screen.getByLabelText("Email").getAttribute("aria-describedby"),
    ).toBe("identifier-error");
  });

  it("links to the forgot password and register pages only when they are on", () => {
    render(<Login {...props} forgotPasswordUrl={null} registerUrl={null} />);

    expect(screen.queryByText("Forgot your password?")).toBeNull();
    expect(screen.queryByText("Register")).toBeNull();
  });

  it("links to the forgot password and register pages when they are on", () => {
    render(<Login {...props} />);

    expect(
      screen
        .getByRole("link", { name: "Forgot your password?" })
        .getAttribute("href"),
    ).toBe("/forgot-password");
    expect(
      screen.getByRole("link", { name: "Register" }).getAttribute("href"),
    ).toBe("/register");
  });

  it("focuses the identifier", () => {
    render(<Login {...props} />);

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });

  it("tells the status of the page", () => {
    render(<Login {...props} status="Your password has been reset." />);

    expect(screen.getByRole("status").textContent).toBe(
      "Your password has been reset.",
    );
  });

  it("translates with the lines of the page", () => {
    inertia.props = {
      translations: { "Log in": "Entrar", Password: "Senha" },
    };

    render(<Login {...props} />);

    expect(screen.getByRole("heading", { name: "Entrar" })).toBeTruthy();
    expect(screen.getByRole("button", { name: "Entrar" })).toBeTruthy();
    expect(screen.getByLabelText("Senha")).toBeTruthy();
  });
});
