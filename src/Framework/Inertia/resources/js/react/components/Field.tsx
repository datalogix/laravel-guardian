interface Props {
    label: string
    name: string
    value: string
    onChange: (value: string) => void
    type?: string
    error?: string
    autoComplete?: string
    inputMode?: 'email' | 'numeric' | 'text'
    placeholder?: string
    autoFocus?: boolean
}

export default function Field({
    label,
    name,
    value,
    onChange,
    type = 'text',
    error,
    autoComplete,
    inputMode,
    placeholder,
    autoFocus = false,
}: Props) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={name} className="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                {label}
            </label>

            <input
                id={name}
                name={name}
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                autoComplete={autoComplete}
                inputMode={inputMode}
                placeholder={placeholder}
                required
                autoFocus={autoFocus}
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? `${name}-error` : undefined}
                className={`block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm placeholder:text-zinc-400 focus:outline-none focus:ring-2 dark:bg-zinc-950 dark:text-zinc-100 ${
                    error
                        ? 'border-red-500 focus:ring-red-500/30'
                        : 'border-zinc-300 focus:ring-zinc-900/20 dark:border-zinc-700 dark:focus:ring-white/20'
                }`}
            />

            {error && (
                <p id={`${name}-error`} role="alert" className="text-sm text-red-600 dark:text-red-400">
                    {error}
                </p>
            )}
        </div>
    )
}
