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
  return (
    <th className={`px-3 py-2 font-medium ${align === 'left' ? 'text-left' : 'text-right'}`} aria-sort={active ? (descending ? 'descending' : 'ascending') : 'none'}>
      <button type="button" onClick={() => onSort(next)} className="inline-flex items-center gap-1 hover:text-slate-900">
        {label}
        <span className="text-xs text-slate-400">{active ? (descending ? '↓' : '↑') : '↕'}</span>
      </button>
    </th>
  )
}
