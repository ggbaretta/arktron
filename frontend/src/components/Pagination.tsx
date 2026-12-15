import { ChevronLeft, ChevronRight } from 'lucide-react'
import type { Paginated } from '../api/types'
import { secondaryButton } from '../lib/styles'

export function Pagination({ meta, onPage }: { meta: Paginated<unknown>['meta']; onPage: (page: number) => void }) {
  if (meta.total === 0) return null
  return (
    <div className="flex items-center justify-between gap-3 border-t border-line px-5 py-4 text-sm text-muted">
      <span>
        {meta.from}–{meta.to} de {meta.total}
      </span>
      <div className="flex gap-2">
        <button type="button" className={secondaryButton} disabled={meta.current_page <= 1} onClick={() => onPage(meta.current_page - 1)}>
          <ChevronLeft aria-hidden className="size-4" />
          Anterior
        </button>
        <button type="button" className={secondaryButton} disabled={meta.current_page >= meta.last_page} onClick={() => onPage(meta.current_page + 1)}>
          Próxima
          <ChevronRight aria-hidden className="size-4" />
        </button>
      </div>
    </div>
  )
}
