import type { LucideIcon } from 'lucide-react'

export function StatCard({
  label,
  value,
  hint,
  icon: Icon,
  featured = false,
}: {
  label: string
  value: string
  hint: string
  icon: LucideIcon
  featured?: boolean
}) {
  return (
    <article className={`rounded-xl border p-4 shadow-xs sm:p-5 ${featured ? 'border-brand bg-brand text-white' : 'border-line bg-white'}`}>
      <div className="flex items-start justify-between gap-3">
        <h2 className={`text-sm font-medium ${featured ? 'text-white/85' : 'text-muted'}`}>{label}</h2>
        <span
          className={`hidden size-8 shrink-0 place-items-center rounded-lg sm:grid ${featured ? 'bg-white/15' : 'bg-brand-soft text-brand'}`}
        >
          <Icon aria-hidden className="size-4" />
        </span>
      </div>
      <p className="mt-2 text-lg font-semibold tracking-tight whitespace-nowrap sm:mt-3 sm:text-[1.65rem]">{value}</p>
      <p className={`mt-1 text-xs sm:text-sm ${featured ? 'text-white/85' : 'text-muted'}`}>{hint}</p>
    </article>
  )
}
