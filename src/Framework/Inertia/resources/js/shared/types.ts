/**
 * The `identifierField` prop: the key and label of the identifier of the fortress, and how its `field()` shows it.
 * An attribute it gives as `null` is not sent, so the page keeps its default.
 */
export interface IdentifierField {
  key: string;
  label: string;
  type: "email" | "text";
  inputmode: "email" | "numeric" | "text";
  autocomplete?: string;
  placeholder?: string;
  mask?: string;
}

/**
 * A page in the menu of a logged-in user (`authenticatedPage()`), with its label translated.
 */
export interface AuthenticatedPage {
  page: string;
  label: string;
  url: string;
  isDangerous: boolean;
}

/**
 * The props every Guardian page gets from its controller, for `usePage<GuardianPageProps>()`. Optional, as the
 * components read them: the page props of the fortress may replace any of them. A type, not an interface, so it
 * meets the index signature of Inertia's `PageProps`.
 */
export type GuardianPageProps = {
  status?: string | null;
  statusType?: string | null;
  endpoints?: Record<string, string>;
  translations?: Record<string, string>;
  slots?: Record<string, string[]>;
  guardianPage?: string;
};

export interface RegisterFormData {
  name: string;
  identifier: string;
  /** Sent only when the page `asksEmail`, apart from the identifier. */
  email: string;
  password: string;
  password_confirmation: string;
  /** The fields of `registrationField()` by name, whose inputs go in the `register.fields` slot. */
  fields: Record<string, string | number | boolean | null>;
}
