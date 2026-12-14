import type { DateRange } from '../api/types'

const PRESETS: { label: string; days: number | null }[] = [
  { label: '7 dias', days: 7 },
  { label: '30 dias', days: 30 },
  { label: '90 dias', days: 90 },
  { label: 'Tudo', days: null },
]

function isoDay(date: Date): string {
  return date.toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' })
}

export function DateRangeFilter({ value, onChange }: { value: DateRange; onChange: (range: DateRange) => void }) {
  const applyPreset = (days: number | null) => {
    if (days === null) return onChange({})
    const from = new Date()
    from.setDate(from.getDate() - (days - 1))
    onChange({ date_from: isoDay(from), date_to: isoDay(new Date()) })
  }

  const input = 'rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm focus:border-slate-500 focus:outline-none'

  return (
    <div className="flex flex-wrap items-center gap-2">
      <div className="flex overflow-hidden rounded-md border border-slate-300 bg-white">
        {PRESETS.map((p) => (
          <button
            key={p.label}
            type="button"
            onClick={() => applyPreset(p.days)}
            className="border-r border-slate-200 px-3 py-1.5 text-sm text-slate-700 last:border-r-0 hover:bg-slate-100"
          >
            {p.label}
          </button>
        ))}
      </div>
      <label className="flex items-center gap-1 text-sm text-slate-600">
        De
        <input
          type="date"
          className={input}
          value={value.date_from ?? ''}
          max={value.date_to}
          onChange={(e) => onChange({ ...value, date_from: e.target.value || undefined })}
        />
      </label>
      <label className="flex items-center gap-1 text-sm text-slate-600">
        Até
        <input
          type="date"
          className={input}
          value={value.date_to ?? ''}
          min={value.date_from}
          onChange={(e) => onChange({ ...value, date_to: e.target.value || undefined })}
        />
      </label>
    </div>
  )
}
