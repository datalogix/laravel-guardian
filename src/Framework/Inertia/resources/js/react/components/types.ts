/**
 * The login field, as the identifier of the fortress shows it: what it leaves out is not sent.
 */
export interface IdentifierField {
    key: string
    label: string
    type: 'email' | 'text'
    inputmode: 'email' | 'numeric' | 'text'
    autocomplete?: string
    placeholder?: string
    mask?: string
    forgotPasswordDescription: string
}

export interface SignedInPage {
    page: string
    label: string
    url: string
    danger: boolean
}

export type PageErrors = Record<string, string>
