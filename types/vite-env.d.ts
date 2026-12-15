// What vite/client declares in the applications the pages are published to.
interface ImportMeta {
  glob<T>(
    pattern: string,
    options: { eager: true; import: "default" },
  ): Record<string, T>;
  readonly env: { readonly DEV: boolean };
}
