import type { InertiaForm } from "@inertiajs/vue3";
import {
  defineComponent,
  inject,
  provide,
  type InjectionKey,
  type PropType,
} from "vue";
import type { RegisterFormData } from "./types";

export type { RegisterFormData };

const registerFormKey: InjectionKey<InertiaForm<RegisterFormData>> = Symbol(
  "guardian:register-form",
);

/**
 * Gives the form to what it wraps, the `register.fields` slot only, like the context of the React page.
 */
export const RegisterFormProvider = defineComponent({
  props: {
    form: {
      type: Object as PropType<InertiaForm<RegisterFormData>>,
      required: true,
    },
  },
  setup(props, { slots }) {
    provide(registerFormKey, props.form);

    return () => slots.default?.();
  },
});

/**
 * The form of the registration page, for the components of the `register.fields` slot: anywhere else it throws.
 *
 * @example
 * const form = useRegisterForm()
 *
 * form.fields.phone ??= '' // <Field v-model="form.fields.phone" name="fields.phone" label="Phone" />
 */
export function useRegisterForm(): InertiaForm<RegisterFormData> {
  const form = inject(registerFormKey);

  if (!form) {
    throw new Error(
      "useRegisterForm() is for the components of the register.fields slot.",
    );
  }

  return form;
}
