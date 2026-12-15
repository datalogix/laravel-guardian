import { useLayoutEffect, useRef, useState, type RefObject } from "react";
import { focusFirstError } from "./focus";

/**
 * The ref of a form and its `onError`: once the errors are in the page, the focus goes to the first of them.
 *
 * @example
 * const [formRef, focusOnError] = useFocusOnError()
 *
 * post(url, { onError: focusOnError }) // <form ref={formRef} onSubmit={submit}>
 */
export function useFocusOnError<T extends HTMLElement = HTMLFormElement>(): [
  RefObject<T | null>,
  () => void,
] {
  const ref = useRef<T>(null);
  // Set with the errors of the form, in the same render: the effect runs once they are in the page.
  const [refusedSubmits, setRefusedSubmits] = useState(0);

  useLayoutEffect(() => {
    if (refusedSubmits > 0) {
      focusFirstError(ref.current ?? undefined);
    }
  }, [refusedSubmits]);

  return [ref, () => setRefusedSubmits((count) => count + 1)];
}
