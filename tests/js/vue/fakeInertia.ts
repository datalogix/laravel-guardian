import { defineComponent, h, reactive } from "vue";

type Data = Record<string, unknown>;
type Errors = Record<string, string>;

export type Options = {
  onError?: (errors: Errors) => void;
  onFinish?: () => void;
};
export type FakeForm = Data & { errors: Errors };

export const inertia = {
  visits: [] as { url: string; data: Data }[],
  respond: (() => {}) as (form: FakeForm, options: Options) => void,
  slots: {} as Record<string, string[]>,
  /** Other props of the page, like its `translations` or `statusType`, read when the page renders. */
  props: {} as Data,
};

export function resetInertia(): void {
  inertia.visits.length = 0;
  inertia.respond = () => {};
  inertia.slots = {};
  inertia.props = {};
}

/**
 * Only what the pages use of Inertia: a form with its data, errors, transform(), post() and reset().
 */
export function fakeInertia(guardianPage: string) {
  return {
    // The title in the page, apart from the other elements.
    Head: defineComponent({
      props: { title: String },
      setup: (props) => () =>
        h("span", { hidden: true, "data-head-title": props.title }),
    }),
    Link: defineComponent({
      props: { href: { type: String, required: true } },
      template: '<a :href="href"><slot /></a>',
    }),
    usePage: () => ({
      props: {
        translations: {},
        slots: inertia.slots,
        guardianPage,
        ...inertia.props,
      },
    }),
    useForm: (initial: Data) => {
      let transform = (data: Data): Data => data;

      const form: FakeForm = reactive({
        ...initial,
        errors: {},
        processing: false,
        transform(callback: (data: Data) => Data) {
          transform = callback;

          return form;
        },
        post(url: string, options: Options) {
          inertia.visits.push({
            url,
            data: transform(
              Object.fromEntries(
                Object.keys(initial).map((key) => [key, form[key]]),
              ),
            ),
          });
          inertia.respond(form, options);
        },
        reset(...fields: string[]) {
          fields.forEach((field) => (form[field] = initial[field]));
        },
      });

      return form;
    },
  };
}
