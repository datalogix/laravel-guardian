import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import Button from "../../../src/Framework/Inertia/resources/js/react/components/Button";

describe("Button", () => {
  it("is a plain button by default", () => {
    render(<Button>Log in</Button>);

    const button = screen.getByRole("button", { name: "Log in" });

    expect(button.getAttribute("type")).toBe("button");
    expect(button.hasAttribute("disabled")).toBe(false);
  });

  it("is disabled while processing", () => {
    render(
      <Button type="submit" processing>
        Log in
      </Button>,
    );

    const button = screen.getByRole("button", { name: "Log in" });

    expect(button.getAttribute("type")).toBe("submit");
    expect(button.hasAttribute("disabled")).toBe(true);
  });

  it("takes the full width when asked", () => {
    render(<Button full>Log in</Button>);

    expect(screen.getByRole("button").classList.contains("w-full")).toBe(true);
  });

  it("stays disabled while processing, whatever disabled says", () => {
    render(
      <Button processing disabled={false}>
        Log in
      </Button>,
    );

    expect(screen.getByRole("button").hasAttribute("disabled")).toBe(true);
  });

  it("is disabled by a bare disabled attribute", () => {
    render(<Button disabled>Log in</Button>);

    expect(screen.getByRole("button").hasAttribute("disabled")).toBe(true);
  });

  it("adds the classes it is given to its own", () => {
    render(
      <Button full className="mt-2">
        Log in
      </Button>,
    );

    const classes = screen.getByRole("button").classList;

    expect(classes.contains("mt-2")).toBe(true);
    expect(classes.contains("w-full")).toBe(true);
    expect(classes.contains("inline-flex")).toBe(true);
  });
});
