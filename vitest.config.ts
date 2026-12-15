import vue from "@vitejs/plugin-vue";
import { defineConfig } from "vitest/config";

export default defineConfig({
  plugins: [
    {
      // The slots folder of the published pages, here with a component of the tests in it.
      name: "guardian-test-slots",
      enforce: "pre",
      transform(code, id) {
        const stack =
          /\/js\/(vue|react)\/components\/GuardianSlot\.(vue|tsx)$/.exec(
            id,
          )?.[1];

        return stack
          ? code.replaceAll("../slots/", `/tests/js/${stack}/slots/`)
          : null;
      },
    },
    vue(),
  ],
  resolve: {
    // Published, the modules both stacks share sit next to the components that import them (`./mask`).
    alias: [
      {
        find: /^\.\/(focus|mask|status|translator|types)$/,
        replacement: new URL(
          "src/Framework/Inertia/resources/js/shared/$1.ts",
          import.meta.url,
        ).pathname,
      },
    ],
  },
  test: {
    environment: "jsdom",
    include: ["tests/js/**/*.test.{ts,tsx}"],
    setupFiles: ["tests/js/setup.ts"],
    coverage: {
      provider: "v8",
      include: ["src/Framework/Inertia/resources/js/**"],
      thresholds: { 100: true },
    },
  },
});
