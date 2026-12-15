import { fireEvent, render, screen } from "@testing-library/vue";
import { describe, expect, it } from "vitest";
import IdentifierField from "../../../src/Framework/Inertia/resources/js/vue/components/IdentifierField.vue";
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
    render(IdentifierField, {
      props: { field: cpf, modelValue: "" },
    });

    const input = screen.getByLabelText("CPF");

    expect(input.getAttribute("name")).toBe("identifier");
    expect(input.getAttribute("type")).toBe("text");
    expect(input.getAttribute("inputmode")).toBe("numeric");
    expect(input.getAttribute("autocomplete")).toBe("username");
    expect(input.getAttribute("placeholder")).toBe("000.000.000-00");
  });

  it("masks what is typed with the mask of the identifier", async () => {
    const updates: string[] = [];

    render(IdentifierField, {
      props: {
        field: cpf,
        modelValue: "",
        "onUpdate:modelValue": (value: string) => updates.push(value),
      },
    });

    await fireEvent.update(screen.getByLabelText("CPF"), "12345678901");

    expect(updates.at(-1)).toBe("123.456.789-01");
  });

  it("takes another name", () => {
    render(IdentifierField, {
      props: { field: cpf, name: "login", modelValue: "" },
    });

    expect(screen.getByLabelText("CPF").getAttribute("name")).toBe("login");
  });

  it("gives the error, the id and the other attributes to the field", () => {
    render(IdentifierField, {
      props: { field: cpf, modelValue: "" },
      attrs: {
        id: "login-identifier",
        error: "Wrong",
        "aria-describedby": "hint",
        maxlength: "14",
      },
    });

    const input = screen.getByLabelText("CPF");

    expect(input.id).toBe("login-identifier");
    expect(input.getAttribute("aria-describedby")).toBe(
      "login-identifier-error hint",
    );
    expect(input.getAttribute("maxlength")).toBe("14");
    expect(screen.getByRole("alert").textContent).toBe("Wrong");
  });
});
