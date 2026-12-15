import { render, screen } from "@testing-library/vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import AuthLayout from "../../../src/Framework/Inertia/resources/js/vue/components/AuthLayout.vue";
import { inertia, resetInertia } from "./fakeInertia";

vi.mock("@inertiajs/vue3", async () =>
  (await import("./fakeInertia")).fakeInertia("login"),
);

// The slots folder of an application is not there: each slot shows its place.
vi.mock(
  "../../../src/Framework/Inertia/resources/js/vue/components/GuardianSlot.vue",
  async () => {
    const { defineComponent, h } = await import("vue");

    return {
      default: defineComponent({
        props: { place: { type: String, required: true } },
        setup: (props) => () => h("p", { "data-place": props.place }),
      }),
    };
  },
);

function places(container: Element): (string | null)[] {
  return [...container.querySelectorAll("[data-place]")].map((element) =>
    element.getAttribute("data-place"),
  );
}

describe("AuthLayout", () => {
  beforeEach(() => {
    resetInertia();
  });

  it("shows the title, in the page and in the head, and the description", () => {
    const { container } = render(AuthLayout, {
      props: { title: "Log in", description: "Enter your details" },
    });

    expect(screen.getByRole("heading", { level: 1 }).textContent).toBe(
      "Log in",
    );
    expect(
      container
        .querySelector("[data-head-title]")
        ?.getAttribute("data-head-title"),
    ).toBe("Log in");
    expect(screen.getByText("Enter your details")).toBeTruthy();
  });

  it("has no description paragraph without a description", () => {
    render(AuthLayout, { props: { title: "Log in" } });

    expect(
      screen.getByRole("heading", { level: 1 }).nextElementSibling,
    ).toBeNull();
  });

  it("tells the status in the live region that is always there", async () => {
    const { rerender } = render(AuthLayout, {
      props: { title: "Log in", status: null },
    });

    expect(screen.getByRole("status").textContent).toBe("");

    await rerender({
      title: "Log in",
      status: "Your password has been reset.",
    });

    expect(screen.getAllByRole("status")).toHaveLength(1);
    expect(screen.getByRole("status").textContent).toBe(
      "Your password has been reset.",
    );
  });

  it("tells a status of the danger type as an alert, with the type of the page by default", () => {
    inertia.props = { statusType: "error" };

    render(AuthLayout, {
      props: { title: "Log in", status: "Your account is locked." },
    });

    expect(screen.queryByRole("status")).toBeNull();
    expect(screen.getAllByRole("alert")).toHaveLength(1);
    expect(screen.getByRole("alert").textContent).toBe(
      "Your account is locked.",
    );
  });

  it("tells a status with the type it is given over that of the page", () => {
    inertia.props = { statusType: "error" };

    render(AuthLayout, {
      props: {
        title: "Log in",
        status: "Link sent.",
        statusType: "success",
      },
    });

    expect(screen.queryByRole("alert")).toBeNull();
    expect(screen.getByRole("status").textContent).toBe("Link sent.");
  });

  it("tells a status given with no type as a success, whatever the type of the page", () => {
    inertia.props = { statusType: "error" };

    render(AuthLayout, {
      props: { title: "Log in", status: "Link sent.", statusType: null },
    });

    expect(screen.queryByRole("alert")).toBeNull();
    expect(screen.getByRole("status").textContent).toBe("Link sent.");
  });

  it("puts the slots of the page around its content", () => {
    const { container } = render(AuthLayout, {
      props: { title: "Log in" },
      slots: { default: '<p data-place="content" />' },
    });

    expect(places(container)).toEqual([
      "login.top",
      "login.before",
      "content",
      "login.after",
    ]);
  });

  it("has no slots outside a Guardian page", () => {
    inertia.props = { guardianPage: undefined };

    const { container } = render(AuthLayout, {
      props: { title: "Account" },
    });

    expect(places(container)).toEqual([]);
  });

  it("shows the footer only when it is given", () => {
    render(AuthLayout, { props: { title: "Log in" } });

    expect(screen.queryByText("Need help?")).toBeNull();
    expect(document.querySelector(".mt-4.text-center")).toBeNull();

    render(AuthLayout, {
      props: { title: "Log in" },
      slots: { footer: "Need help?" },
    });

    expect(screen.getByText("Need help?")).toBeTruthy();
  });

  it("is narrow unless it is wide", async () => {
    const { rerender } = render(AuthLayout, { props: { title: "Log in" } });

    const width = () =>
      screen.getByRole("heading", { level: 1 }).closest(".w-full")?.classList;

    expect(width()?.contains("max-w-sm")).toBe(true);

    await rerender({ title: "Log in", wide: true });

    expect(width()?.contains("max-w-2xl")).toBe(true);
    expect(width()?.contains("max-w-sm")).toBe(false);
  });
});
