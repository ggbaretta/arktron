import { useState, type FormEvent } from 'react'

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

const FIELDS: { key: FilterKey; label: string; type?: string; placeholder?: string; inputMode?: 'decimal' | 'numeric' }[] = [
  { key: 'reference', label: 'Código de referência', placeholder: 'PED-1001' },
  { key: 'customer_name', label: 'Nome do cliente', placeholder: 'Maria' },
  { key: 'customer_email', label: 'E-mail do cliente', placeholder: 'maria@exemplo.com' },
  { key: 'customer_cpf', label: 'CPF do cliente', placeholder: '000.000.000-00', inputMode: 'numeric' },
  { key: 'date_from', label: 'Data inicial', type: 'date' },
  { key: 'date_to', label: 'Data final', type: 'date' },
  { key: 'amount_min', label: 'Valor mínimo', placeholder: '0,00', inputMode: 'decimal' },
  { key: 'amount_max', label: 'Valor máximo', placeholder: '0,00', inputMode: 'decimal' },
]

const ERROR_MESSAGES: Partial<Record<FilterKey, string>> = {
  customer_cpf: 'CPF inválido.',
  date_to: 'A data final deve ser igual ou posterior à inicial.',
  amount_min: 'Informe um valor como 100 ou 100,50.',
  amount_max: 'Valor máximo inválido ou menor que o mínimo.',
}

/** Accepts Brazilian ("1.250,50") or plain ("1250.50") notation and sends the API format. */
export function normalizeAmount(value: string): string {
  const v = value.trim()
  return v.includes(',') ? v.replace(/\./g, '').replace(',', '.') : v
}

export function PurchaseFilters({
  initial,
  onSubmit,
  errors = {},
}: {
  initial: FilterValues
  onSubmit: (values: FilterValues) => void
  errors?: Record<string, string[]>
}) {
  const [values, setValues] = useState<FilterValues>(initial)

  const submit = (e: FormEvent) => {
    e.preventDefault()
    const out: FilterValues = {}
    for (const key of FILTER_KEYS) {
      const raw = values[key]?.trim()
      if (!raw) continue
      out[key] = key === 'amount_min' || key === 'amount_max' ? normalizeAmount(raw) : raw
    }
    onSubmit(out)
  }

  const clear = () => {
    setValues({})
    onSubmit({})
  }

  return (
    <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" noValidate>
      {FIELDS.map((f) => {
        const error = errors[f.key]?.length ? (ERROR_MESSAGES[f.key] ?? 'Valor inválido.') : null
        const id = `filter-${f.key}`
        return (
          <div key={f.key} className="flex flex-col gap-1">
            <label htmlFor={id} className="text-xs font-medium text-slate-600">
              {f.label}
            </label>
            <input
              id={id}
              type={f.type ?? 'text'}
              inputMode={f.inputMode}
              placeholder={f.placeholder}
              value={values[f.key] ?? ''}
              aria-invalid={error ? true : undefined}
              aria-describedby={error ? `${id}-error` : undefined}
              onChange={(e) => setValues((v) => ({ ...v, [f.key]: e.target.value }))}
              className={`rounded-md border bg-white px-3 py-2 text-sm focus:outline-none ${
                error ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-slate-500'
              }`}
            />
            {error && (
              <span id={`${id}-error`} className="text-xs text-red-600">
                {error}
              </span>
            )}
          </div>
        )
      })}
      <div className="flex gap-2 sm:col-span-2 lg:col-span-4">
        <button type="submit" className="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
          Buscar
        </button>
        <button type="button" onClick={clear} className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">
          Limpar
        </button>
      </div>
    </form>
  )
}
