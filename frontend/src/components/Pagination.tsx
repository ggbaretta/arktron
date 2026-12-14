import type { Paginated } from '../api/types'

export function Pagination({ meta, onPage }: { meta: Paginated<unknown>['meta']; onPage: (page: number) => void }) {
  if (meta.total === 0) return null
  const btn = 'rounded-md border border-slate-300 px-3 py-1 text-sm disabled:cursor-not-allowed disabled:opacity-40 hover:bg-slate-100'
  return (
    <div className="flex items-center justify-between pt-4 text-sm text-slate-600">
      <span>
        {meta.from}–{meta.to} de {meta.total}
      </span>
      <div className="flex gap-2">
        <button className={btn} disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>
          Anterior
        </button>
        <button className={btn} disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>
          Próxima
        </button>
      </div>
    </div>
  )
}
