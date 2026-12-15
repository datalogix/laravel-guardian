import { describe, expect, it } from "vitest";
import { alertVariant } from "../../../src/Framework/Inertia/resources/js/shared/status";

describe("alertVariant", () => {
  it.each([
    ["danger", "danger"],
    ["error", "danger"],
    ["warning", "warning"],
    ["success", "success"],
    ["info", "success"],
    [null, "success"],
    [undefined, "success"],
  ] as const)("shows a status of type %s as %s", (type, variant) => {
    expect(alertVariant(type)).toBe(variant);
  });
});
