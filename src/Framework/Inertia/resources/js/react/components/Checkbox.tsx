import type { ReactNode } from 'react'

interface Props {
    name: string
    checked: boolean
    onChange: (checked: boolean) => void
    error?: string
    children: ReactNode
}

export default function Checkbox({ name, checked, onChange, error, children }: Props) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={name} className="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                <input
                    id={name}
                    name={name}
                    type="checkbox"
                    checked={checked}
                    onChange={(event) => onChange(event.target.checked)}
                    aria-invalid={error ? 'true' : undefined}
                    aria-describedby={error ? `${name}-error` : undefined}
                    className="mt-0.5 h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900/30 dark:border-zinc-600 dark:bg-zinc-950"
                />
                <span>{children}</span>
            </label>

            {error && (
                <p id={`${name}-error`} role="alert" className="text-sm text-red-600 dark:text-red-400">
                    {error}
                </p>
            )}
        </div>
    )
}
