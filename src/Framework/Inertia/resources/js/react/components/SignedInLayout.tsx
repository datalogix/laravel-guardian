import type { ReactNode } from 'react'
import AuthLayout from './AuthLayout'

interface Props {
    title: string
    description?: string
    status?: string | null
    wide?: boolean
    footer?: ReactNode
    children: ReactNode
}

// The pages of a signed-in user's account. Replace it with the layout of your application, with its menu.
export default function SignedInLayout(props: Props) {
    return <AuthLayout {...props} />
}
