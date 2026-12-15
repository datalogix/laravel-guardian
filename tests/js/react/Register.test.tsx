import { act, fireEvent, render, screen } from "@testing-library/react";
import { Component, type ReactNode } from "react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import Register from "../../../src/Framework/Inertia/resources/js/react/Register";
import { useRegisterForm } from "../../../src/Framework/Inertia/resources/js/react/components/registerForm";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("register"),
);

// The slots folder of an application is not there: each slot shows what useRegisterForm() gives it.
vi.mock(
  "../../../src/Framework/Inertia/resources/js/react/components/GuardianSlot",
  () => ({
    default: function SlotProbe({ place }: { place: string }) {
      return (
        <Refused place={place}>
          <FormOf place={place} />
        </Refused>
      );
    },
  }),
);

function FormOf({ place }: { place: string }) {
  return (
    <p>{`${place} has the form of ${useRegisterForm().data.name || "nobody"}`}</p>
  );
}

class Refused extends Component<
  { place: string; children: ReactNode },
  { message: string | null }
> {
  state = { message: null };

  static getDerivedStateFromError(error: Error) {
    return { message: error.message };
  }

  render() {
    return this.state.message ? (
      <p>{`${this.props.place}: ${this.state.message}`}</p>
    ) : (
      this.props.children
    );
  }
}

const props = {
  identifierField: {
    key: "username",
    label: "Username",
    type: "text" as const,
    inputmode: "text" as const,
  },
  loginUrl: null,
  fields: {},
  status: null,
  endpoints: { submit: "/register" },
};

function fillIn(): void {
  fireEvent.change(screen.getByLabelText("Name"), {
    target: { value: "Ana" },
  });
  fireEvent.change(screen.getByLabelText("Username"), {
    target: { value: "ana" },
  });
  fireEvent.change(screen.getByLabelText("Password"), {
    target: { value: "secret" },
  });
  fireEvent.change(screen.getByLabelText("Confirm password"), {
    target: { value: "secret" },
  });
}

describe("Register", () => {
  beforeEach(() => {
    resetInertia();
    // React reports the error of the register.before slot, caught by its error boundary.
    vi.spyOn(console, "error").mockImplementation(() => {});
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("leaves the email out when it does not ask for one", () => {
    render(<Register {...props} asksEmail={false} />);

    expect(screen.queryByLabelText("Email")).toBeNull();

    fillIn();
    fireEvent.click(screen.getByRole("button", { name: "Create account" }));

    expect(inertia.visits).toHaveLength(1);
    expect(inertia.visits[0]?.data).not.toHaveProperty("email");
  });

  it("sends the email when it asks for one", () => {
    render(<Register {...props} asksEmail />);

    fillIn();
    fireEvent.change(screen.getByLabelText("Email"), {
      target: { value: "ana@example.com" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Create account" }));

    expect(inertia.visits[0]?.data).toHaveProperty("email", "ana@example.com");
  });

  it("gives its form to the register.fields slot only", () => {
    render(<Register {...props} asksEmail={false} />);

    fireEvent.change(screen.getByLabelText("Name"), {
      target: { value: "Ana" },
    });

    expect(
      screen.getByText("register.fields has the form of Ana"),
    ).toBeTruthy();
    expect(
      screen.getByText(
        "register.before: useRegisterForm() is for the components of the register.fields slot.",
      ),
    ).toBeTruthy();
  });

  it("sends the registration fields of the page", () => {
    render(
      <Register
        {...props}
        asksEmail={false}
        fields={{ phone: "", newsletter: false }}
      />,
    );

    fillIn();
    fireEvent.click(screen.getByRole("button", { name: "Create account" }));

    expect(inertia.visits).toEqual([
      {
        url: "/register",
        data: {
          name: "Ana",
          identifier: "ana",
          password: "secret",
          password_confirmation: "secret",
          fields: { phone: "", newsletter: false },
        },
      },
    ]);
  });

  it("focuses the name", () => {
    render(<Register {...props} asksEmail={false} />);

    expect(document.activeElement).toBe(screen.getByLabelText("Name"));
  });

  it("clears the passwords and focuses the first error when refused", () => {
    inertia.respond = (form, options) => {
      const errors = {
        identifier: "The username has already been taken.",
      };

      form.setErrors(errors);
      options.onError?.(errors);
      options.onFinish?.();
    };

    render(<Register {...props} asksEmail={false} />);

    fillIn();
    screen.getByLabelText<HTMLInputElement>("Confirm password").focus();
    act(() => {
      fireEvent.click(screen.getByRole("button", { name: "Create account" }));
    });

    expect(document.activeElement).toBe(screen.getByLabelText("Username"));
    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
    expect(
      screen.getByLabelText<HTMLInputElement>("Confirm password").value,
    ).toBe("");
    expect(screen.getByLabelText<HTMLInputElement>("Name").value).toBe("Ana");
  });

  it("links to the login page only when it is on", () => {
    const { rerender } = render(<Register {...props} asksEmail={false} />);

    // A link with no href has no link role: look for its text.
    expect(screen.queryByText("Log in")).toBeNull();

    rerender(<Register {...props} asksEmail={false} loginUrl="/login" />);

    expect(
      screen.getByRole("link", { name: "Log in" }).getAttribute("href"),
    ).toBe("/login");
  });
});
