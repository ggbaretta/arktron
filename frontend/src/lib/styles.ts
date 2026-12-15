/** Class names shared by form controls, buttons and tables. */
export const inputClass =
  'h-9 rounded-lg border bg-white px-3 text-sm text-ink shadow-xs placeholder:text-muted/60 transition-colors hover:border-brand/50 focus:border-brand'

const button = 'inline-flex h-9 items-center gap-2 rounded-lg text-sm font-medium shadow-xs transition-colors'

export const primaryButton = `${button} bg-brand px-4 text-white hover:bg-brand-hover`

export const secondaryButton = `${button} border border-line bg-white px-3 text-ink hover:bg-canvas disabled:cursor-not-allowed disabled:opacity-45 disabled:hover:bg-white`

export const headRow = 'border-b border-line bg-canvas/60 text-xs text-muted'
export const headCell = 'whitespace-nowrap px-3 py-3 font-medium first:pl-5 last:pr-5'
export const bodyCell = 'h-14 whitespace-nowrap px-3 first:pl-5 last:pr-5'
