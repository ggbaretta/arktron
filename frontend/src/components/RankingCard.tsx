import { formatBRL } from '../lib/format'
import { Card } from './Card'
import { Empty } from './States'

export interface RankingItem {
  label: string
  value: number
}

/** Horizontal bar chart: one series, one color, every bar labeled with its value. */
export function RankingCard({
  title,
  subtitle,
  items,
  stale,
}: {
  title: string
  subtitle: string
  items: RankingItem[]
  stale: boolean
}) {
  const max = Math.max(...items.map((item) => item.value))

  return (
    <Card title={title} subtitle={subtitle} stale={stale}>
      {items.length === 0 ? (
        <Empty label="Sem compras no período." />
      ) : (
        <ol className="space-y-4 p-5">
          {items.map((item, index) => (
            <li key={index} className="flex gap-3">
              <span className="w-5 shrink-0 text-sm text-muted tabular-nums">{index + 1}</span>
              <div className="min-w-0 flex-1">
                <div className="flex justify-between gap-3 text-sm">
                  <span className="truncate" title={item.label}>
                    {item.label}
                  </span>
                  <span className="font-semibold tabular-nums">{formatBRL(item.value)}</span>
                </div>
                <div className="mt-1.5 h-2 rounded-r bg-canvas">
                  <div data-bar className="h-full rounded-r bg-brand" style={{ width: `${max > 0 ? (item.value / max) * 100 : 0}%` }} />
                </div>
              </div>
            </li>
          ))}
        </ol>
      )}
    </Card>
  )
}
