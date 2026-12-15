import { fireEvent, render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import IdentifierField from "../../../src/Framework/Inertia/resources/js/react/components/IdentifierField";
import type { IdentifierField as IdentifierFieldMetadata } from "../../../src/Framework/Inertia/resources/js/shared/types";

const cpf: IdentifierFieldMetadata = {
  key: "cpf",
  label: "CPF",
  type: "text",
  inputmode: "numeric",
  autocomplete: "username",
  placeholder: "000.000.000-00",
  mask: "999.999.999-99",
};

describe("IdentifierField", () => {
  it("renders the input the identifier field describes", () => {
    render(<IdentifierField field={cpf} value="" onChange={() => {}} />);

    const input = screen.getByLabelText("CPF");

    expect(input.getAttribute("name")).toBe("identifier");
    expect(input.getAttribute("type")).toBe("text");
    expect(input.getAttribute("inputmode")).toBe("numeric");
    expect(input.getAttribute("autocomplete")).toBe("username");
    expect(input.getAttribute("placeholder")).toBe("000.000.000-00");
  });

  it("masks what is typed with the mask of the identifier", () => {
    const updates: string[] = [];

    render(
      <IdentifierField
        field={cpf}
        value=""
        onChange={(value) => updates.push(value)}
      />,
    );

    fireEvent.change(screen.getByLabelText("CPF"), {
      target: { value: "12345678901" },
    });

    expect(updates.at(-1)).toBe("123.456.789-01");
  });

  it("takes another name", () => {
    render(
      <IdentifierField field={cpf} name="login" value="" onChange={() => {}} />,
    );

    expect(screen.getByLabelText("CPF").getAttribute("name")).toBe("login");
  });

  it("gives the error, the id and the other props to the field", () => {
    render(
      <IdentifierField
        field={cpf}
        value=""
        onChange={() => {}}
        id="login-identifier"
        error="Wrong"
        aria-describedby="hint"
        maxLength={14}
      />,
    );

    const input = screen.getByLabelText("CPF");

    expect(input.id).toBe("login-identifier");
    expect(input.getAttribute("aria-describedby")).toBe(
      "login-identifier-error hint",
    );
    expect(input.getAttribute("maxlength")).toBe("14");
    expect(screen.getByRole("alert").textContent).toBe("Wrong");
  });
});
