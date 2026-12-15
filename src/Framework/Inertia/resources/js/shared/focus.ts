/**
 * Focuses the first error under `root`, in document order: an invalid field (`aria-invalid="true"`), or an alert
 * with `tabindex="-1"` telling an error with no field of its own, like that of the token of a reset link. Run it after
 * a refused submit, once the errors render.
 *
 * @example
 * focusFirstError(formElement)
 */
export function focusFirstError(root: ParentNode = document): void {
  root
    .querySelector<HTMLElement>(
      '[aria-invalid="true"], [role="alert"][tabindex="-1"]',
    )
    ?.focus();
}
