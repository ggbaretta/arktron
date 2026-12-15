import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react'
import { headCell } from '../lib/styles'

/** Table header that toggles between ascending ("key") and descending ("-key") sort. */
export function SortHeader<S extends string>({
  label,
  sortKey,
  sort,
  onSort,
  align = 'right',
}: {
  label: string
  sortKey: string
  sort: S
  onSort: (sort: S) => void
  align?: 'left' | 'right'
}) {
  const active = sort === sortKey || sort === `-${sortKey}`
  const descending = sort === `-${sortKey}`
  const next = (active && descending ? sortKey : `-${sortKey}`) as S
  const Icon = active ? (descending ? ArrowDown : ArrowUp) : ArrowUpDown
  return (
    <th className={`${headCell} ${align === 'left' ? 'text-left' : 'text-right'}`} aria-sort={active ? (descending ? 'descending' : 'ascending') : 'none'}>
      <button type="button" onClick={() => onSort(next)} className={`inline-flex items-center gap-1.5 hover:text-ink ${active ? 'text-ink' : ''}`}>
        {label}
        <Icon aria-hidden className={`size-3.5 ${active ? 'text-brand' : 'opacity-60'}`} />
      </button>
    </th>
  )
}
