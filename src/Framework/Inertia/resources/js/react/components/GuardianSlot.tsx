import { usePage } from '@inertiajs/react'
import { createElement, type ComponentType } from 'react'

// The components of the plugins and of the application, published to the slots folder next to the pages.
const components = import.meta.glob<ComponentType>('../slots/*.tsx', { eager: true, import: 'default' })

export default function GuardianSlot({ name }: { name: string }) {
    const { slots } = usePage<{ slots?: Record<string, string[]> }>().props

    return (
        <>
            {(slots?.[name] ?? []).map((component) => {
                const resolved = components[`../slots/${component}.tsx`]

                return resolved ? createElement(resolved, { key: component }) : null
            })}
        </>
    )
}
