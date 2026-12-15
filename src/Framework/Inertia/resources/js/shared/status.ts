export type AlertVariant = "success" | "warning" | "danger";

/**
 * The variant of the alert of a status flashed with a type, like `Status::flash($message, 'danger')`: `error` gives
 * `danger` too, and no type, or one it doesn't know, `success`.
 *
 * @example
 * alertVariant(page.props.statusType) // 'danger' for `Status::flash($message, 'error')`
 */
export function alertVariant(type?: string | null): AlertVariant {
  if (type === "danger" || type === "error") {
    return "danger";
  }

  return type === "warning" ? "warning" : "success";
}
