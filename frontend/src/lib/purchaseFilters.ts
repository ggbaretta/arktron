export const FILTER_KEYS = [
  'reference',
  'customer_name',
  'customer_email',
  'customer_cpf',
  'date_from',
  'date_to',
  'amount_min',
  'amount_max',
] as const

export type FilterKey = (typeof FILTER_KEYS)[number]
export type FilterValues = Partial<Record<FilterKey, string>>

/** Accepts Brazilian ("1.250,50") or plain ("1250.50") notation and sends the API format. */
export function normalizeAmount(value: string): string {
  const v = value.trim()
  return v.includes(',') ? v.replace(/\./g, '').replace(',', '.') : v
}
