import { describe, expect, it } from "vitest";
import {
  applyMask,
  maskInput,
} from "../../../src/Framework/Inertia/resources/js/shared/mask";

describe("applyMask", () => {
  it("leaves the value as it is without a mask", () => {
    expect(applyMask("12ab", undefined)).toBe("12ab");
    expect(applyMask("12ab", null)).toBe("12ab");
    expect(applyMask("12ab", "")).toBe("12ab");
  });

  it("formats digits, letters and either", () => {
    expect(applyMask("12345678901", "999.999.999-99")).toBe("123.456.789-01");
    expect(applyMask("ab12", "aa-99")).toBe("ab-12");
    expect(applyMask("a1b2", "****")).toBe("a1b2");
  });

  it("stops at the end of what was typed, without a literal after it", () => {
    expect(applyMask("123", "999.999")).toBe("123");
    expect(applyMask("1234", "999.999")).toBe("123.4");
  });

  it("drops what the token refuses and what goes past the mask", () => {
    expect(applyMask("1a2b3", "999")).toBe("123");
    expect(applyMask("12345", "99-99")).toBe("12-34");
  });

  it("keeps a value already formatted, typed or pasted, as it is", () => {
    expect(applyMask("123.456.789-01", "999.999.999-99")).toBe(
      "123.456.789-01",
    );
    expect(applyMask(" 123 456 789 01 ", "999.999.999-99")).toBe(
      "123.456.789-01",
    );
  });

  it("skips a literal already in the value, even one a token would take", () => {
    expect(applyMask("+55 11", "+55 99")).toBe("+55 11");
    expect(applyMask("11", "+55 99")).toBe("+55 11");
  });

  it("takes only ASCII letters, like Alpine", () => {
    expect(applyMask("éa", "a")).toBe("a");
  });
});

describe("maskInput", () => {
  function input(
    value: string,
    caret: number,
    type = "text",
  ): HTMLInputElement {
    const element = document.createElement("input");
    element.type = type;
    element.value = value;

    if (type === "text") {
      element.setSelectionRange(caret, caret);
    }

    return element;
  }

  it("writes the masked value back with the caret where it was in it", () => {
    const element = input("1234", 4);

    expect(maskInput(element, "999.999")).toBe("123.4");
    expect(element.value).toBe("123.4");
    expect(element.selectionStart).toBe(5);
  });

  it("keeps the caret in the middle of the value", () => {
    const element = input("12x3.456", 3);

    expect(maskInput(element, "999.999")).toBe("123.456");
    expect(element.selectionStart).toBe(2);
  });

  it("leaves the input alone when masking changes nothing", () => {
    const element = input("123.4", 2);

    expect(maskInput(element, "999.999")).toBe("123.4");
    expect(element.selectionStart).toBe(2);
  });

  it("masks an email input, which has no caret to place", () => {
    const element = input("ab1", 0, "email");

    expect(maskInput(element, "aa")).toBe("ab");
    expect(element.value).toBe("ab");
  });
});
