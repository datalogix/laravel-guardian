import { usePage } from "@inertiajs/react";
import { createElement, useEffect, useRef, type ComponentType } from "react";
import type { GuardianPageProps } from "./types";

// The components of the plugins and of the application, published to the slots folder next to the pages.
const components = import.meta.glob<ComponentType>("../slots/*.tsx", {
  eager: true,
  import: "default",
});

export default function GuardianSlot({ place }: { place: string }) {
  const { slots } = usePage<GuardianPageProps>().props;
  const names = slots?.[place] ?? [];
  // A component the server names but no file of the folder has, like one of a plugin not published yet.
  const missing = names
    .filter((name) => !components[`../slots/${name}.tsx`])
    .join(", ");

  // Once per page: a refused submit gives the page new props, but the same missing components,
  // and StrictMode, running the effect twice, keeps the ref.
  const warnedRef = useRef("");

  useEffect(() => {
    if (missing && missing !== warnedRef.current && import.meta.env.DEV) {
      warnedRef.current = missing;
      console.warn(
        `Guardian: the ${place} slot has no component in ../slots for ${missing}.`,
      );
    }
  }, [place, missing]);

  return (
    <>
      {names.map((name, index) => {
        const found = components[`../slots/${name}.tsx`];

        // The same component can be in a slot more than once: the list only changes with the page, so its
        // position is a stable key.
        return found
          ? // eslint-disable-next-line @eslint-react/no-array-index-key
            createElement(found, { key: `${name}-${index}` })
          : null;
      })}
    </>
  );
}
