import { cleanup as cleanupReact } from "@testing-library/react";
import { cleanup as cleanupVue } from "@testing-library/vue";
import { afterEach } from "vitest";

afterEach(() => {
  cleanupReact();
  cleanupVue();
});
