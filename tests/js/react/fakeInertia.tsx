import { useRef, useState, type ReactNode } from "react";

type Data = Record<string, unknown>;
type Errors = Record<string, string>;

export type Options = {
  onError?: (errors: Errors) => void;
  onFinish?: () => void;
};
export type FakeForm = { setErrors: (errors: Errors) => void };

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

function useForm<T extends Data>(initial: T) {
  const [data, setData] = useState(initial);
  const [errors, setErrors] = useState<Errors>({});
  const transformRef = useRef((value: T): Data => value);

  return {
    data,
    errors,
    processing: false,
    setData: (key: string, value: unknown) =>
      setData((current) => ({ ...current, [key]: value })),
    transform: (callback: (value: T) => Data) => {
      transformRef.current = callback;
    },
    post: (url: string, options: Options) => {
      inertia.visits.push({ url, data: transformRef.current(data) });
      inertia.respond({ setErrors }, options);
    },
    reset: (...fields: string[]) =>
      setData((current) => ({
        ...current,
        ...Object.fromEntries(fields.map((field) => [field, initial[field]])),
      })),
  };
}

/**
 * Only what the pages use of Inertia: a form with its data, errors, setData(), transform(), post() and reset().
 */
export function fakeInertia(guardianPage: string) {
  return {
    // The title in the page, apart from the other elements: React would hoist a <title> to the head of the document.
    Head: ({ title }: { title?: string }) => (
      <span hidden data-head-title={title} />
    ),
    Link: ({
      href,
      method,
      children,
    }: {
      href: string;
      method?: string;
      children: ReactNode;
    }) => (
      <a href={href} data-method={method}>
        {children}
      </a>
    ),
    // It stands in for the hook of Inertia, under its name.
    // eslint-disable-next-line @eslint-react/no-unnecessary-use-prefix
    usePage: () => ({
      props: {
        translations: {},
        slots: inertia.slots,
        guardianPage,
        ...inertia.props,
      },
    }),
    useForm,
  };
}
