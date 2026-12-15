import { nextTick, useTemplateRef } from "vue";
import { focusFirstError } from "./focus";

/**
 * The `onError` of the form with the template ref `refName`: once the errors are in the page, the focus goes to the
 * first of them.
 *
 * @example
 * const focusOnError = useFocusOnError()
 *
 * form.post(url, { onError: focusOnError }) // <form ref="formElement" @submit.prevent="submit">
 */
export function useFocusOnError(refName = "formElement"): () => void {
  const form = useTemplateRef<HTMLFormElement>(refName);

  return () => {
    nextTick(() => focusFirstError(form.value ?? undefined));
  };
}
