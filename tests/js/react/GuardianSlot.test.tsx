import { render } from "@testing-library/react";
import { StrictMode } from "react";
import { afterEach, describe, expect, it, vi } from "vitest";
import GuardianSlot from "../../../src/Framework/Inertia/resources/js/react/components/GuardianSlot";

vi.mock("@inertiajs/react", () => ({
  usePage: () => ({
    props: {
      slots: {
        "login.before": ["Missing", "Other"],
        "login.after": ["Promo", "Promo"],
      },
    },
  }),
}));

describe("GuardianSlot", () => {
  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("renders nothing for the components the slots folder does not have, and warns once", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    const { container, rerender } = render(
      <GuardianSlot place="login.before" />,
    );
    rerender(<GuardianSlot place="login.before" />);

    expect(container.innerHTML).toBe("");
    expect(warn).toHaveBeenCalledTimes(1);
    expect(warn).toHaveBeenCalledWith(
      "Guardian: the login.before slot has no component in ../slots for Missing, Other.",
    );
  });
  it("renders the components of the slots folder, the same one as often as it is named", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    const { getAllByText } = render(<GuardianSlot place="login.after" />);

    expect(getAllByText("Promo")).toHaveLength(2);
    expect(warn).not.toHaveBeenCalled();
  });

  it("warns once under StrictMode, which runs the effect twice", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    render(
      <StrictMode>
        <GuardianSlot place="login.before" />
      </StrictMode>,
    );

    expect(warn).toHaveBeenCalledTimes(1);
  });

  it("does not warn for a slot with no components, even after one that warned", () => {
    const warn = vi.spyOn(console, "warn").mockImplementation(() => {});

    const { container, rerender } = render(
      <GuardianSlot place="login.before" />,
    );
    rerender(<GuardianSlot place="login.empty" />);

    expect(container.innerHTML).toBe("");
    expect(warn).toHaveBeenCalledTimes(1);
  });
});
