import { fireEvent, render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import ConfirmPassword from "../../../src/Framework/Inertia/resources/js/vue/ConfirmPassword.vue";
import { inertia, resetInertia } from "./fakeInertia";
import { renderOnVisit } from "./renderOnVisit";

vi.mock("@inertiajs/vue3", async () =>
  (await import("./fakeInertia")).fakeInertia("confirm-password"),
);

const props = { status: null, endpoints: { submit: "/confirm-password" } };

describe("ConfirmPassword", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("posts the password and clears it when finished", async () => {
    inertia.respond = (_form, options) => options.onFinish?.();

    render(ConfirmPassword, { props });

    await fireEvent.update(screen.getByLabelText("Password"), "secret");
    await fireEvent.click(screen.getByRole("button", { name: "Confirm" }));

    expect(inertia.visits).toEqual([
      { url: "/confirm-password", data: { password: "secret" } },
    ]);
    expect(screen.getByLabelText<HTMLInputElement>("Password").value).toBe("");
  });

  it("focuses the password", async () => {
    await renderOnVisit(ConfirmPassword, props);

    expect(document.activeElement).toBe(screen.getByLabelText("Password"));
  });

  it("focuses the password when refused", async () => {
    inertia.respond = (form, options) => {
      form.errors = { password: "The provided password is incorrect." };
      options.onError?.(form.errors);
      options.onFinish?.();
    };

    render(ConfirmPassword, { props });

    await fireEvent.update(screen.getByLabelText("Password"), "wrong");
    await fireEvent.click(screen.getByRole("button", { name: "Confirm" }));
    await nextTick();

    expect(document.activeElement).toBe(screen.getByLabelText("Password"));
    expect(
      screen.getByLabelText("Password").getAttribute("aria-describedby"),
    ).toBe("password-error");
  });
});
