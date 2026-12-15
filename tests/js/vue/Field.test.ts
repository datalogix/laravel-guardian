import { fireEvent, render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import Field from "../../../src/Framework/Inertia/resources/js/vue/components/Field.vue";
import { renderOnVisit } from "./renderOnVisit";

describe("Field", () => {
  it("links its error to the input", () => {
    render(Field, {
      props: {
        label: "Login",
        name: "identifier",
        modelValue: "",
        error: "Wrong",
      },
    });

    const input = screen.getByLabelText("Login");

    expect(input.getAttribute("aria-invalid")).toBe("true");
    expect(input.getAttribute("aria-describedby")).toBe("identifier-error");
    expect(screen.getByRole("alert").id).toBe("identifier-error");
    expect(screen.getByRole("alert").textContent).toBe("Wrong");
  });

  it("has no error attributes without an error", () => {
    render(Field, {
      props: { label: "Login", name: "identifier", modelValue: "" },
    });

    const input = screen.getByLabelText("Login");

    expect(input.hasAttribute("aria-invalid")).toBe(false);
    expect(input.hasAttribute("aria-describedby")).toBe(false);
  });

  it("takes an id of its own, which the label and the error follow", () => {
    render(Field, {
      props: {
        label: "Login",
        name: "identifier",
        id: "login-identifier",
        modelValue: "",
        error: "Wrong",
      },
    });

    const input = screen.getByLabelText("Login");

    expect(input.id).toBe("login-identifier");
    expect(input.getAttribute("aria-describedby")).toBe(
      "login-identifier-error",
    );
    expect(screen.getByRole("alert").id).toBe("login-identifier-error");
  });

  it("reads the description of the caller after the error", () => {
    render(Field, {
      props: {
        label: "Password",
        name: "password",
        modelValue: "",
        error: "Too short",
      },
      attrs: { "aria-describedby": "hint" },
    });

    expect(
      screen.getByLabelText("Password").getAttribute("aria-describedby"),
    ).toBe("password-error hint");
  });

  it("masks what is typed", async () => {
    const updates: string[] = [];

    render(Field, {
      props: {
        label: "CPF",
        name: "identifier",
        modelValue: "",
        mask: "999.999.999-99",
        "onUpdate:modelValue": (value: string) => updates.push(value),
      },
    });

    const input = screen.getByLabelText<HTMLInputElement>("CPF");

    await fireEvent.update(input, "12345678901");

    expect(input.value).toBe("123.456.789-01");
    expect(updates.at(-1)).toBe("123.456.789-01");
  });

  it("masks an email input, which has no caret to place", async () => {
    const updates: string[] = [];

    render(Field, {
      props: {
        label: "Login",
        name: "identifier",
        type: "email",
        modelValue: "",
        mask: "aaa",
        "onUpdate:modelValue": (value: string) => updates.push(value),
      },
    });

    const input = screen.getByLabelText<HTMLInputElement>("Login");

    await fireEvent.update(input, "ab1");

    expect(input.value).toBe("ab");
    expect(updates.at(-1)).toBe("ab");
  });

  it("shows a value given by the page masked", () => {
    render(Field, {
      props: {
        label: "CPF",
        name: "identifier",
        modelValue: "12345678901",
        mask: "999.999.999-99",
      },
    });

    expect(screen.getByLabelText<HTMLInputElement>("CPF").value).toBe(
      "123.456.789-01",
    );
  });

  it("focuses the input when mounted with autofocus, as Inertia visits do not load the document", async () => {
    await renderOnVisit(Field, {
      label: "Login",
      name: "identifier",
      modelValue: "",
      autofocus: true,
    });

    expect(document.activeElement).toBe(screen.getByLabelText("Login"));
  });

  it("is a text input unless told otherwise", () => {
    render(Field, {
      props: { label: "Login", name: "identifier", modelValue: "" },
    });

    expect(screen.getByLabelText("Login").getAttribute("type")).toBe("text");
  });

  it("is required unless told otherwise", () => {
    render(Field, {
      props: { label: "Login", name: "identifier", modelValue: "" },
    });
    render(Field, {
      props: {
        label: "Phone",
        name: "phone",
        modelValue: "",
        required: false,
      },
    });

    expect(screen.getByLabelText("Login").hasAttribute("required")).toBe(true);
    expect(screen.getByLabelText("Phone").hasAttribute("required")).toBe(false);
  });

  it("gives the other attributes to the input, not to its wrapper", () => {
    const { container } = render(Field, {
      props: { label: "Login", name: "identifier", modelValue: "" },
      attrs: { maxlength: "10" },
    });

    expect(screen.getByLabelText("Login").getAttribute("maxlength")).toBe("10");
    expect(container.firstElementChild?.hasAttribute("maxlength")).toBe(false);
  });
});
