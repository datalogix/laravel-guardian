import type { InputHTMLAttributes, ReactNode } from "react";

// The other attributes, like a `required`, go to the input, not to its wrapper.
type Props = Omit<
  InputHTMLAttributes<HTMLInputElement>,
  "name" | "checked" | "onChange" | "type" | "children"
> & {
  name: string;
  /** By default its name: the label and the error follow it. */
  id?: string;
  checked: boolean;
  onChange: (checked: boolean) => void;
  error?: string;
  children: ReactNode;
  /** The caller's description, read after the error. */
  "aria-describedby"?: string;
};

export default function Checkbox({
  name,
  id,
  checked,
  onChange,
  error,
  children,
  "aria-describedby": ariaDescribedBy,
  ...attributes
}: Props) {
  const inputId = id ?? name;
  const describedBy =
    [error ? `${inputId}-error` : null, ariaDescribedBy]
      .filter(Boolean)
      .join(" ") || undefined;

  return (
    <div className="space-y-1.5">
      <label
        htmlFor={inputId}
        className="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300"
      >
        <input
          {...attributes}
          id={inputId}
          name={name}
          type="checkbox"
          checked={checked}
          onChange={(event) => onChange(event.target.checked)}
          aria-invalid={error ? "true" : undefined}
          aria-describedby={describedBy}
          className="mt-0.5 h-4 w-4 accent-zinc-900 dark:accent-zinc-100"
        />
        <span>{children}</span>
      </label>

      {error && (
        <p
          id={`${inputId}-error`}
          role="alert"
          className="text-sm text-red-600 dark:text-red-400"
        >
          {error}
        </p>
      )}
    </div>
  );
}
