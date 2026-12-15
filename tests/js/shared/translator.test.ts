import { describe, expect, it } from "vitest";
import { makeTranslator } from "../../../src/Framework/Inertia/resources/js/shared/translator";

describe("makeTranslator", () => {
  it("falls back to the line without a translation or without lines", () => {
    expect(makeTranslator(() => ({}))("Log in")).toBe("Log in");
    expect(makeTranslator(() => undefined)("Log in")).toBe("Log in");
  });

  it("reads the lines on each call", () => {
    let lines: Record<string, string> = { "Log in": "Entrar" };
    const t = makeTranslator(() => lines);

    expect(t("Log in")).toBe("Entrar");
    lines = { "Log in": "Iniciar sesión" };
    expect(t("Log in")).toBe("Iniciar sesión");
  });

  it("replaces the longest placeholder first", () => {
    const t = makeTranslator(() => ({}));

    expect(t(":count of :count_total", { count: 1, count_total: 3 })).toBe(
      "1 of 3",
    );
  });

  it("replaces in one pass, leaving a placeholder in a value as it is", () => {
    const t = makeTranslator(() => ({}));

    expect(
      t("Sent to :email by :name", {
        email: ":name@example.com",
        name: "Ana",
      }),
    ).toBe("Sent to :name@example.com by Ana");
  });

  it("leaves a placeholder without a value, and escapes the names", () => {
    const t = makeTranslator(() => ({}));

    expect(t("Hi :name :other", { name: "Ana" })).toBe("Hi Ana :other");
    expect(t("a :x.y b :x", { "x.y": 1, x: 2 })).toBe("a 1 b 2");
  });

  it("reads a dot in a name as a dot, not as any character", () => {
    const t = makeTranslator(() => ({}));

    expect(t(":a.b and :axb", { "a.b": 1 })).toBe("1 and :axb");
  });

  it("leaves the colons of a line without values as they are", () => {
    const t = makeTranslator(() => ({
      "Time: :minutes": "Tempo: :minutes",
    }));

    expect(t("Time: :minutes")).toBe("Tempo: :minutes");
    expect(t("Time: :minutes", {})).toBe("Tempo: :minutes");
  });

  it("replaces the capitalized and upper-case forms, like Laravel", () => {
    const t = makeTranslator(() => ({}));

    expect(t(":Name / :NAME / :name", { name: "ana" })).toBe("Ana / ANA / ana");
  });
});
