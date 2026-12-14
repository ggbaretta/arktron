const TIMEZONE = 'America/Sao_Paulo'

const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const compactBrl = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
  notation: 'compact',
  maximumFractionDigits: 1,
})
const integer = new Intl.NumberFormat('pt-BR')
const dateTime = new Intl.DateTimeFormat('pt-BR', {
  timeZone: TIMEZONE,
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

/** The API sends money as decimal strings ("1234.50"). */
export function formatBRL(decimal: string | number): string {
  return brl.format(Number(decimal))
}

export function formatCompactBRL(value: number): string {
  return compactBrl.format(value)
}

export function formatInteger(value: number): string {
  return integer.format(value)
}

export function formatDateTime(iso: string): string {
  return dateTime.format(new Date(iso)).replace(',', '')
}

export function formatCpf(value: string): string {
  const d = value.replace(/\D/g, '')
  return d.length === 11 ? `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6, 9)}-${d.slice(9)}` : value
}
