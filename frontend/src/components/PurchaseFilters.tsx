import { RotateCcw, Search } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import { FILTER_KEYS, normalizeAmount, type FilterKey, type FilterValues } from '../lib/purchaseFilters'
import { inputClass, primaryButton, secondaryButton } from '../lib/styles'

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
    <form onSubmit={submit} className="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4" noValidate>
      {FIELDS.map((f) => {
        const error = errors[f.key]?.length ? (ERROR_MESSAGES[f.key] ?? 'Valor inválido.') : null
        const id = `filter-${f.key}`
        return (
          <div key={f.key} className="flex min-w-0 flex-col gap-1.5">
            <label htmlFor={id} className="text-sm font-medium text-muted">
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
              className={`${inputClass} ${error ? 'border-red-500' : 'border-line'}`}
            />
            {error && (
              <span id={`${id}-error`} className="text-sm text-red-700">
                {error}
              </span>
            )}
          </div>
        )
      })}
      <div className="mt-1 flex gap-2 border-t border-line pt-5 sm:col-span-2 xl:col-span-4">
        <button type="submit" className={primaryButton}>
          <Search aria-hidden className="size-4" />
          Buscar
        </button>
        <button type="button" onClick={clear} className={secondaryButton}>
          <RotateCcw aria-hidden className="size-4" />
          Limpar
        </button>
      </div>
    </form>
  )
}
