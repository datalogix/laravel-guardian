import { fireEvent, render, screen } from "@testing-library/vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import Register from "../../../src/Framework/Inertia/resources/js/vue/Register.vue";
import { inertia, resetInertia } from "./fakeInertia";
import { renderOnVisit } from "./renderOnVisit";

vi.mock("@inertiajs/vue3", async () =>
  (await import("./fakeInertia")).fakeInertia("register"),
);

// The slots folder of an application is not there: each slot shows what useRegisterForm() gives it.
vi.mock(
  "../../../src/Framework/Inertia/resources/js/vue/components/GuardianSlot.vue",
  async () => {
    const { defineComponent, h } = await import("vue");
    const { useRegisterForm } =
      await import("../../../src/Framework/Inertia/resources/js/vue/components/registerForm");

    return {
      default: defineComponent({
        props: { place: { type: String, required: true } },
        setup(props) {
          let outcome: () => string;

          try {
            const form = useRegisterForm();

            outcome = () =>
              `${props.place} has the form of ${form.name || "nobody"}`;
          } catch (error) {
            outcome = () => `${props.place}: ${(error as Error).message}`;
          }

          return () => h("p", outcome());
        },
      }),
    };
  },
);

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

async function fillIn(): Promise<void> {
  await fireEvent.update(screen.getByLabelText("Name"), "Ana");
  await fireEvent.update(screen.getByLabelText("Username"), "ana");
  await fireEvent.update(screen.getByLabelText("Password"), "secret");
  await fireEvent.update(screen.getByLabelText("Confirm password"), "secret");
}

describe("Register", () => {
  beforeEach(() => {
    resetInertia();
    // Vue tells of the form not provided to the slots outside register.fields before useRegisterForm() throws.
    vi.spyOn(console, "warn").mockImplementation(() => {});
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("leaves the email out when it does not ask for one", async () => {
    render(Register, { props: { ...props, asksEmail: false } });

    expect(screen.queryByLabelText("Email")).toBeNull();

    await fillIn();
    await fireEvent.click(
      screen.getByRole("button", { name: "Create account" }),
    );

    expect(inertia.visits).toHaveLength(1);
    expect(inertia.visits[0]?.data).not.toHaveProperty("email");
  });

  it("sends the email when it asks for one", async () => {
    render(Register, { props: { ...props, asksEmail: true } });

    await fillIn();
    await fireEvent.update(screen.getByLabelText("Email"), "ana@example.com");
    await fireEvent.click(
      screen.getByRole("button", { name: "Create account" }),
    );

    expect(inertia.visits[0]?.data).toHaveProperty("email", "ana@example.com");
  });

  it("gives its form to the register.fields slot only", async () => {
    render(Register, { props: { ...props, asksEmail: false } });

    await fireEvent.update(screen.getByLabelText("Name"), "Ana");

    expect(
      screen.getByText("register.fields has the form of Ana"),
    ).toBeTruthy();
    expect(
      screen.getByText(
        "register.before: useRegisterForm() is for the components of the register.fields slot.",
      ),
    ).toBeTruthy();
  });
  it("sends the registration fields of the page", async () => {
    render(Register, {
      props: {
        ...props,
        asksEmail: false,
        fields: { phone: "", newsletter: false },
      },
    });

    await fillIn();
    await fireEvent.click(
      screen.getByRole("button", { name: "Create account" }),
    );

    expect(inertia.visits[0]?.data).toHaveProperty("fields", {
      phone: "",
      newsletter: false,
    });
  });

  it("focuses the name", async () => {
    await renderOnVisit(Register, { ...props, asksEmail: false });

    expect(document.activeElement).toBe(screen.getByLabelText("Name"));
  });

  it("clears the passwords and focuses the first error when refused", async () => {
    inertia.respond = (form, options) => {
      form.errors = {
        identifier: "The username has already been taken.",
      };
      options.onError?.(form.errors);
      options.onFinish?.();
    };

    render(Register, { props: { ...props, asksEmail: false } });

    await fillIn();
    await fireEvent.click(
      screen.getByRole("button", { name: "Create account" }),
    );
    await nextTick();

    expect(document.activeElement).toBe(screen.getByLabelText("Username"));
    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
    expect(
      screen.getByLabelText<HTMLInputElement>("Confirm password").value,
    ).toBe("");
    expect(screen.getByLabelText<HTMLInputElement>("Name").value).toBe("Ana");
  });

  it("links to the login page only when it is on", () => {
    render(Register, { props: { ...props, asksEmail: false } });

    // A link with no href has no link role: look for its text.
    expect(screen.queryByText("Log in")).toBeNull();

    render(Register, {
      props: { ...props, asksEmail: false, loginUrl: "/login" },
    });

    expect(
      screen.getByRole("link", { name: "Log in" }).getAttribute("href"),
    ).toBe("/login");
  });
});
