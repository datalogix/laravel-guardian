import { act, fireEvent, render, screen } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import ConfirmPassword from "../../../src/Framework/Inertia/resources/js/react/ConfirmPassword";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/react", async () =>
  (await import("./fakeInertia")).fakeInertia("confirm-password"),
);

const props = { status: null, endpoints: { submit: "/confirm-password" } };

describe("ConfirmPassword", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("posts the password and clears it when finished", () => {
    inertia.respond = (_form, options) => options.onFinish?.();

    render(<ConfirmPassword {...props} />);

    fireEvent.change(screen.getByLabelText("Password"), {
      target: { value: "secret" },
    });
    fireEvent.click(screen.getByRole("button", { name: "Confirm" }));

    expect(inertia.visits).toEqual([
      { url: "/confirm-password", data: { password: "secret" } },
    ]);
    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
  });

  it("focuses the password", () => {
    render(<ConfirmPassword {...props} />);

    expect(document.activeElement).toBe(screen.getByLabelText("Password"));
  });

  it("focuses the password when refused", () => {
    inertia.respond = (form, options) => {
      const errors = { password: "The provided password is incorrect." };

      form.setErrors(errors);
      options.onError?.(errors);
      options.onFinish?.();
    };

    render(<ConfirmPassword {...props} />);

    fireEvent.change(screen.getByLabelText("Password"), {
      target: { value: "wrong" },
    });
    screen.getByLabelText<HTMLInputElement>("Password").blur();
    act(() => {
      fireEvent.click(screen.getByRole("button", { name: "Confirm" }));
    });

    expect(document.activeElement).toBe(screen.getByLabelText("Password"));
    expect(
      screen.getByLabelText("Password").getAttribute("aria-describedby"),
    ).toBe("password-error");
  });
});
