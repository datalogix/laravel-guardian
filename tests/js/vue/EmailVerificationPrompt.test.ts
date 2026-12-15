import { fireEvent, render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import EmailVerificationPrompt from "../../../src/Framework/Inertia/resources/js/vue/EmailVerificationPrompt.vue";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/vue3", async () =>
  (await import("./fakeInertia")).fakeInertia("email-verification-prompt"),
);

const props = {
  logoutUrl: "/logout",
  status: null,
  endpoints: { submit: "/email/verification-notification" },
};

describe("EmailVerificationPrompt", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("asks for another verification email", async () => {
    render(EmailVerificationPrompt, { props });

    await fireEvent.click(
      screen.getByRole("button", { name: "Resend verification email" }),
    );

    expect(inertia.visits).toEqual([
      { url: "/email/verification-notification", data: {} },
    ]);
  });

  it("logs out with a POST", () => {
    render(EmailVerificationPrompt, { props });

    const link = screen.getByRole("link", { name: "Log out" });

    expect(link.getAttribute("href")).toBe("/logout");
    expect(link.getAttribute("method")).toBe("post");
  });

  it("has no log out link when there is no logout page", () => {
    render(EmailVerificationPrompt, {
      props: { ...props, logoutUrl: null },
    });

    // A link with no href has no link role: look for its text.
    expect(screen.queryByText("Log out")).toBeNull();
  });
});
