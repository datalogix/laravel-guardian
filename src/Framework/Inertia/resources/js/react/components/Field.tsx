import type { InputHTMLAttributes } from "react";
import { applyMask, maskInput } from "./mask";

// The other attributes, like a `maxLength`, go to the input, not to its wrapper.
type Props = Omit<
  InputHTMLAttributes<HTMLInputElement>,
  "name" | "value" | "onChange"
> & {
  label: string;
  name: string;
  /** By default its name: the label and the error follow it. */
  id?: string;
  value: string;
  onChange: (value: string) => void;
  error?: string;
  mask?: string;
  /** The caller's description, read after the error. */
  "aria-describedby"?: string;
};

export default function Field({
  label,
  name,
  id,
  value,
  onChange,
  type = "text",
  error,
  mask,
  required = true,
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
        className="block text-sm font-medium text-zinc-700 dark:text-zinc-200"
      >
        {label}
      </label>

      <input
        {...attributes}
        id={inputId}
        name={name}
        type={type}
        value={applyMask(value, mask)}
        // Masked in the input itself: React then finds the input as it renders it and leaves the caret alone.
        onChange={(event) => onChange(maskInput(event.target, mask))}
        required={required}
        aria-invalid={error ? "true" : undefined}
        aria-describedby={describedBy}
        className={`block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:ring-2 focus:outline-none dark:bg-zinc-950 dark:text-zinc-100 ${
          error
            ? "border-red-500 focus:ring-red-500/30"
            : "border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20"
        }`}
      />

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
