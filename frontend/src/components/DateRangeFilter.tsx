import type { DateRange } from '../api/types'
import { inputClass } from '../lib/styles'

const PRESETS: { label: string; days: number | null }[] = [
  { label: '7 dias', days: 7 },
  { label: '30 dias', days: 30 },
  { label: '90 dias', days: 90 },
  { label: 'Tudo', days: null },
]

function isoDay(date: Date): string {
  return date.toLocaleDateString('en-CA', { timeZone: 'America/Sao_Paulo' })
}

function presetRange(days: number | null): DateRange {
  if (days === null) return {}
  const from = new Date()
  from.setDate(from.getDate() - (days - 1))
  return { date_from: isoDay(from), date_to: isoDay(new Date()) }
}

export function DateRangeFilter({ value, onChange }: { value: DateRange; onChange: (range: DateRange) => void }) {
  const isSelected = (days: number | null) => {
    const preset = presetRange(days)
    return value.date_from === preset.date_from && value.date_to === preset.date_to
  }

  return (
    <div className="flex flex-wrap items-center gap-3">
      <div className="flex rounded-lg border border-line bg-white p-1 shadow-xs">
        {PRESETS.map((p) => (
          <button
            key={p.label}
            type="button"
            aria-pressed={isSelected(p.days)}
            onClick={() => onChange(presetRange(p.days))}
            className={`h-7 rounded-md px-3 text-sm font-medium transition-colors ${
              isSelected(p.days) ? 'bg-brand text-white' : 'text-muted hover:bg-canvas hover:text-ink'
            }`}
          >
            {p.label}
          </button>
        ))}
      </div>
      <label className="flex items-center gap-2 text-sm text-muted">
        De
        <input
          type="date"
          className={`${inputClass} border-line`}
          value={value.date_from ?? ''}
          max={value.date_to}
          onChange={(e) => onChange({ ...value, date_from: e.target.value || undefined })}
        />
      </label>
      <label className="flex items-center gap-2 text-sm text-muted">
        Até
        <input
          type="date"
          className={`${inputClass} border-line`}
          value={value.date_to ?? ''}
          min={value.date_from}
          onChange={(e) => onChange({ ...value, date_to: e.target.value || undefined })}
        />
      </label>
    </div>
  )
}
