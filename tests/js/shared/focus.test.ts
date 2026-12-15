import { afterEach, describe, expect, it } from "vitest";
import { focusFirstError } from "../../../src/Framework/Inertia/resources/js/shared/focus";

describe("focusFirstError", () => {
  afterEach(() => {
    document.body.innerHTML = "";
  });

  it("focuses the first error in document order", () => {
    document.body.innerHTML = `
            <form>
                <div role="alert" tabindex="-1" id="token">Expired</div>
                <input id="email" aria-invalid="true">
            </form>`;

    focusFirstError();

    expect(document.activeElement?.id).toBe("token");
  });

  it("skips an alert that cannot take the focus and a valid field", () => {
    document.body.innerHTML = `
            <form>
                <p role="alert">The error of a field</p>
                <input id="name">
                <input id="email" aria-invalid="true">
            </form>`;

    focusFirstError();

    expect(document.activeElement?.id).toBe("email");
  });

  it("skips a field that says it is valid", () => {
    document.body.innerHTML = `
            <form>
                <input id="name" aria-invalid="false">
                <input id="email" aria-invalid="true">
            </form>`;

    focusFirstError();

    expect(document.activeElement?.id).toBe("email");
  });

  it("looks only under the root it is given", () => {
    document.body.innerHTML =
      '<input id="outside" aria-invalid="true"><form><input id="inside" aria-invalid="true"></form>';

    focusFirstError(document.querySelector("form")!);

    expect(document.activeElement?.id).toBe("inside");
  });

  it("does nothing without an error", () => {
    document.body.innerHTML = '<form><input id="name"></form>';

    expect(() => focusFirstError()).not.toThrow();
    expect(document.activeElement).toBe(document.body);
  });
});
