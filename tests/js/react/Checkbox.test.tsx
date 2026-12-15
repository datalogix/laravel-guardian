import { fireEvent, render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import Checkbox from "../../../src/Framework/Inertia/resources/js/react/components/Checkbox";

describe("Checkbox", () => {
  it("tells when it is checked and unchecked", () => {
    const updates: boolean[] = [];

    const { rerender } = render(
      <Checkbox
        name="remember"
        checked={false}
        onChange={(checked) => updates.push(checked)}
      >
        Remember me
      </Checkbox>,
    );

    fireEvent.click(screen.getByLabelText("Remember me"));

    rerender(
      <Checkbox
        name="remember"
        checked
        onChange={(checked) => updates.push(checked)}
      >
        Remember me
      </Checkbox>,
    );

    fireEvent.click(screen.getByLabelText("Remember me"));

    expect(updates).toEqual([true, false]);
  });

  it("links its error to the input", () => {
    render(
      <Checkbox
        name="terms"
        checked={false}
        onChange={() => {}}
        error="Accept the terms."
      >
        I accept
      </Checkbox>,
    );

    const input = screen.getByLabelText("I accept");

    expect(input.getAttribute("aria-invalid")).toBe("true");
    expect(input.getAttribute("aria-describedby")).toBe("terms-error");
    expect(screen.getByRole("alert").id).toBe("terms-error");
    expect(screen.getByRole("alert").textContent).toBe("Accept the terms.");
  });

  it("has no error attributes without an error", () => {
    render(
      <Checkbox name="terms" checked={false} onChange={() => {}}>
        I accept
      </Checkbox>,
    );

    const input = screen.getByLabelText("I accept");

    expect(input.hasAttribute("aria-invalid")).toBe(false);
    expect(input.hasAttribute("aria-describedby")).toBe(false);
    expect(screen.queryByRole("alert")).toBeNull();
  });

  it("takes an id of its own, which the label and the error follow", () => {
    render(
      <Checkbox
        name="terms"
        id="register-terms"
        checked={false}
        onChange={() => {}}
        error="Accept the terms."
      >
        I accept
      </Checkbox>,
    );

    const input = screen.getByLabelText("I accept");

    expect(input.id).toBe("register-terms");
    expect(input.getAttribute("aria-describedby")).toBe("register-terms-error");
    expect(screen.getByRole("alert").id).toBe("register-terms-error");
  });

  it("reads the description of the caller after the error", () => {
    render(
      <Checkbox
        name="terms"
        checked={false}
        onChange={() => {}}
        error="Accept the terms."
        aria-describedby="hint"
      >
        I accept
      </Checkbox>,
    );

    expect(
      screen.getByLabelText("I accept").getAttribute("aria-describedby"),
    ).toBe("terms-error hint");
  });

  it("gives the other attributes to the input, not to its wrapper", () => {
    const { container } = render(
      <Checkbox name="terms" checked={false} onChange={() => {}} required>
        I accept
      </Checkbox>,
    );

    expect(screen.getByRole("checkbox").hasAttribute("required")).toBe(true);
    expect(container.firstElementChild?.hasAttribute("required")).toBe(false);
  });
});
