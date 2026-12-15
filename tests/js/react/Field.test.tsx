import { fireEvent, render, screen } from "@testing-library/react";
import { useState } from "react";
import { describe, expect, it } from "vitest";
import Field from "../../../src/Framework/Inertia/resources/js/react/components/Field";

function MaskedField({
  type = "text",
  mask,
  updates,
}: {
  type?: string;
  mask: string;
  updates: string[];
}) {
  const [value, setValue] = useState("");

  return (
    <Field
      label="Login"
      name="identifier"
      type={type}
      mask={mask}
      value={value}
      onChange={(masked) => {
        updates.push(masked);
        setValue(masked);
      }}
    />
  );
}

describe("Field", () => {
  it("links its error to the input", () => {
    render(
      <Field
        label="Login"
        name="identifier"
        value=""
        onChange={() => {}}
        error="Wrong"
      />,
    );

    const input = screen.getByLabelText("Login");

    expect(input.getAttribute("aria-invalid")).toBe("true");
    expect(input.getAttribute("aria-describedby")).toBe("identifier-error");
    expect(screen.getByRole("alert").id).toBe("identifier-error");
    expect(screen.getByRole("alert").textContent).toBe("Wrong");
  });

  it("has no error attributes without an error", () => {
    render(
      <Field label="Login" name="identifier" value="" onChange={() => {}} />,
    );

    const input = screen.getByLabelText("Login");

    expect(input.hasAttribute("aria-invalid")).toBe(false);
    expect(input.hasAttribute("aria-describedby")).toBe(false);
  });

  it("takes an id of its own, which the label and the error follow", () => {
    render(
      <Field
        label="Login"
        name="identifier"
        id="login-identifier"
        value=""
        onChange={() => {}}
        error="Wrong"
      />,
    );

    const input = screen.getByLabelText("Login");

    expect(input.id).toBe("login-identifier");
    expect(input.getAttribute("aria-describedby")).toBe(
      "login-identifier-error",
    );
    expect(screen.getByRole("alert").id).toBe("login-identifier-error");
  });

  it("reads the description of the caller after the error", () => {
    render(
      <Field
        label="Password"
        name="password"
        value=""
        onChange={() => {}}
        error="Too short"
        aria-describedby="hint"
      />,
    );

    expect(
      screen.getByLabelText("Password").getAttribute("aria-describedby"),
    ).toBe("password-error hint");
  });

  it("masks what is typed", () => {
    const updates: string[] = [];

    render(<MaskedField mask="999.999.999-99" updates={updates} />);

    const input = screen.getByLabelText<HTMLInputElement>("Login");

    fireEvent.change(input, { target: { value: "12345678901" } });

    expect(input.value).toBe("123.456.789-01");
    expect(updates.at(-1)).toBe("123.456.789-01");
  });

  it("masks an email input, which has no caret to place", () => {
    const updates: string[] = [];

    render(<MaskedField type="email" mask="aaa" updates={updates} />);

    const input = screen.getByLabelText<HTMLInputElement>("Login");

    fireEvent.change(input, { target: { value: "ab1" } });

    expect(input.value).toBe("ab");
    expect(updates.at(-1)).toBe("ab");
  });

  it("shows a value given by the page masked", () => {
    render(
      <Field
        label="CPF"
        name="identifier"
        value="12345678901"
        mask="999.999.999-99"
        onChange={() => {}}
      />,
    );

    expect(screen.getByLabelText<HTMLInputElement>("CPF").value).toBe(
      "123.456.789-01",
    );
  });

  it("is a text input unless told otherwise", () => {
    render(
      <Field label="Login" name="identifier" value="" onChange={() => {}} />,
    );

    expect(screen.getByLabelText("Login").getAttribute("type")).toBe("text");
  });

  it("is required unless told otherwise", () => {
    render(
      <Field label="Login" name="identifier" value="" onChange={() => {}} />,
    );
    render(
      <Field
        label="Phone"
        name="phone"
        value=""
        onChange={() => {}}
        required={false}
      />,
    );

    expect(screen.getByLabelText("Login").hasAttribute("required")).toBe(true);
    expect(screen.getByLabelText("Phone").hasAttribute("required")).toBe(false);
  });

  it("gives the other attributes to the input, not to its wrapper", () => {
    const { container } = render(
      <Field
        label="Login"
        name="identifier"
        value=""
        onChange={() => {}}
        maxLength={10}
      />,
    );

    expect(screen.getByLabelText("Login").getAttribute("maxlength")).toBe("10");
    expect(container.firstElementChild?.hasAttribute("maxlength")).toBe(false);
  });
});
