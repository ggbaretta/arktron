import type { ReactNode } from 'react'

/** The content sets its own padding, so tables can reach the edges. `stale` dims it while new data loads. */
export function Card({
  title,
  subtitle,
  badge,
  stale = false,
  children,
}: {
  title: string
  subtitle: string
  badge?: string
  stale?: boolean
  children: ReactNode
}) {
  return (
    <section className="min-w-0 overflow-hidden rounded-xl border border-line bg-white shadow-xs">
      <div className="flex items-center justify-between gap-4 border-b border-line px-5 py-4">
        <div>
          <h2 className="font-semibold tracking-tight">{title}</h2>
          <p className="mt-0.5 text-sm text-muted">{subtitle}</p>
        </div>
        {badge && <span className="shrink-0 rounded-full bg-canvas px-2.5 py-1 text-xs text-muted">{badge}</span>}
      </div>
      <div className={`transition-opacity ${stale ? 'opacity-50' : ''}`}>{children}</div>
    </section>
  )
}
