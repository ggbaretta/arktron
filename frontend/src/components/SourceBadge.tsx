import type { Purchase } from '../api/types'

const SOURCES: Record<Purchase['source'], { label: string; className: string }> = {
  api: { label: 'API', className: 'bg-canvas text-muted' },
  woocommerce: { label: 'Woo', className: 'bg-amber-soft text-[#7a4f00]' },
}

export function SourceBadge({ source }: { source: Purchase['source'] }) {
  const { label, className } = SOURCES[source]
  return <span className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium ${className}`}>{label}</span>
}
