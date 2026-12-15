import {
  act,
  fireEvent,
  render,
  renderHook,
  screen,
} from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { useFocusOnError } from "../../../src/Framework/Inertia/resources/js/react/components/useFocusOnError";

function RefusedForm() {
  const [formRef, focusOnError] = useFocusOnError();

  return (
    <form ref={formRef}>
      <input aria-label="Name" aria-invalid="true" />
      <button type="button" onClick={focusOnError}>
        Refuse
      </button>
    </form>
  );
}

describe("useFocusOnError", () => {
  it("focuses nothing until a submit is refused", () => {
    render(<RefusedForm />);

    expect(document.activeElement).toBe(document.body);
  });

  it("focuses the first error of its form, not of the page", () => {
    render(
      <>
        <input aria-label="Search" aria-invalid="true" />
        <RefusedForm />
      </>,
    );

    fireEvent.click(screen.getByRole("button", { name: "Refuse" }));

    expect(document.activeElement).toBe(screen.getByLabelText("Name"));
  });

  it("focuses the first error of the page when its ref is on no element", () => {
    const { result } = renderHook(() => useFocusOnError());

    render(<input aria-label="Email" aria-invalid="true" />);

    act(() => {
      result.current[1]();
    });

    expect(document.activeElement).toBe(screen.getByLabelText("Email"));
  });
});
