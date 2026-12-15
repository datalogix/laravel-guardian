import type { ComponentProps } from "react";
import Field from "./Field";
import type { IdentifierField as IdentifierFieldMetadata } from "./types";

// The other props, like an `error`, an `id` or `autoFocus`, go to the Field.
type Props = Omit<
  ComponentProps<typeof Field>,
  | "name"
  | "label"
  | "type"
  | "autoComplete"
  | "inputMode"
  | "mask"
  | "placeholder"
> & {
  /** The `identifierField` the page receives. */
  field: IdentifierFieldMetadata;
  name?: string;
};

export default function IdentifierField({
  field,
  name = "identifier",
  ...attributes
}: Props) {
  return (
    <Field
      {...attributes}
      name={name}
      label={field.label}
      type={field.type}
      autoComplete={field.autocomplete}
      inputMode={field.inputmode}
      mask={field.mask}
      placeholder={field.placeholder}
    />
  );
}
