import type { InertiaFormProps } from "@inertiajs/react";
import { createContext, use } from "react";
import type { RegisterFormData } from "./types";

export type { RegisterFormData };

/**
 * Gives the form of the registration page to what it wraps, the `register.fields` slot only.
 */
export const RegisterFormContext =
  createContext<InertiaFormProps<RegisterFormData> | null>(null);

/**
 * The form of the registration page, for the components of the `register.fields` slot: anywhere else it throws.
 *
 * @example
 * const form = useRegisterForm()
 *
 * <Field
 *     name="fields.phone"
 *     label="Phone"
 *     value={String(form.data.fields.phone ?? '')}
 *     onChange={(value) => form.setData('fields', { ...form.data.fields, phone: value })}
 * />
 */
export function useRegisterForm(): InertiaFormProps<RegisterFormData> {
  const form = use(RegisterFormContext);

  if (!form) {
    throw new Error(
      "useRegisterForm() is for the components of the register.fields slot.",
    );
  }

  return form;
}
