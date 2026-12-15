import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api, ApiError } from '../api/client'
import type { Purchase, PurchaseSort } from '../api/types'
import { Card } from '../components/Card'
import { PageHeader } from '../components/PageHeader'
import { Pagination } from '../components/Pagination'
import { PurchaseDetail } from '../components/PurchaseDetail'
import { PurchaseFilters } from '../components/PurchaseFilters'
import { FILTER_KEYS, type FilterValues } from '../lib/purchaseFilters'
import { SourceBadge } from '../components/SourceBadge'
import { SortHeader } from '../components/SortHeader'
import { Empty, ErrorState, Loading } from '../components/States'
import { formatBRL, formatDateTime, formatInteger } from '../lib/format'
import { bodyCell, headCell, headRow } from '../lib/styles'
import { useSearchParamsState } from '../lib/useSearchParamsState'

const URL_KEYS = [...FILTER_KEYS, 'sort', 'page'] as const
const SORTS: PurchaseSort[] = ['purchased_at', '-purchased_at', 'amount', '-amount']

const countLabel = (total: number) =>
  total === 1 ? '1 compra encontrada' : `${formatInteger(total)} compras encontradas`

export function PurchasesPage() {
  const [params, setParams] = useSearchParamsState(URL_KEYS)
  const [selected, setSelected] = useState<Purchase | null>(null)

  const sort: PurchaseSort = SORTS.includes(params.sort as PurchaseSort) ? (params.sort as PurchaseSort) : '-purchased_at'
  const page = Math.max(1, Number(params.page) || 1)
  const filters: FilterValues = Object.fromEntries(FILTER_KEYS.filter((k) => params[k]).map((k) => [k, params[k]]))

  const query = useQuery({
    queryKey: ['purchases', filters, sort, page],
    queryFn: ({ signal }) => api.searchPurchases({ ...filters, sort, page, per_page: 20 }, signal),
    placeholderData: keepPreviousData,
    retry: (count, error) => !(error instanceof ApiError && error.status === 422) && count < 1,
  })

  const applyFilters = (values: FilterValues) => {
    const cleared = Object.fromEntries(FILTER_KEYS.map((k) => [k, values[k]]))
    setParams({ ...cleared, page: undefined })
  }

  const fieldErrors = query.error instanceof ApiError ? query.error.fieldErrors : {}

  return (
    <div className="space-y-6">
      <PageHeader title="Compras" subtitle="Busque por código, cliente, data ou valor." />

      <Card title="Filtros de busca" subtitle="Preencha um ou mais campos.">
        {/* key forces the form to reset when the URL changes (e.g. back button) */}
        <PurchaseFilters key={JSON.stringify(filters)} initial={filters} onSubmit={applyFilters} errors={fieldErrors} />
      </Card>

      <Card
        title={query.data ? countLabel(query.data.meta.total) : 'Resultados'}
        subtitle="Clique em uma compra para ver os detalhes."
        stale={query.isPlaceholderData}
      >
        {query.isPending ? (
          <Loading rows={10} />
        ) : query.isError ? (
          <ErrorState error={query.error} />
        ) : query.data.data.length === 0 ? (
          <Empty label="Nenhuma compra encontrada para esses filtros." />
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead className={headRow}>
                  <tr>
                    <th className={`${headCell} text-left`}>Referência</th>
                    <SortHeader label="Data" sortKey="purchased_at" sort={sort} onSort={(s) => setParams({ sort: s, page: undefined })} align="left" />
                    <th className={`${headCell} text-left`}>Cliente</th>
                    <th className={`${headCell} text-right`}>Itens</th>
                    <th className={`${headCell} text-right`}>Desconto</th>
                    <SortHeader label="Valor" sortKey="amount" sort={sort} onSort={(s) => setParams({ sort: s, page: undefined })} />
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {query.data.data.map((p) => (
                    <tr
                      key={p.reference}
                      tabIndex={0}
                      onClick={() => setSelected(p)}
                      onKeyDown={(e) => {
                        if (e.key !== 'Enter') return
                        e.preventDefault() // otherwise the same key press would click "Fechar", which gets the focus
                        setSelected(p)
                      }}
                      className="cursor-pointer transition-colors hover:bg-canvas/70 focus-visible:-outline-offset-2"
                    >
                      <td className={bodyCell}>
                        <span className="mr-2 font-medium">{p.reference}</span>
                        <SourceBadge source={p.source} />
                      </td>
                      <td className={`${bodyCell} text-muted tabular-nums`}>{formatDateTime(p.purchased_at)}</td>
                      <td className={bodyCell}>
                        <div className="font-medium">{p.customer.name}</div>
                        <div className="text-xs text-muted">{p.customer.email}</div>
                      </td>
                      <td className={`${bodyCell} text-right tabular-nums`}>{p.items.reduce((n, i) => n + i.quantity, 0)}</td>
                      <td className={`${bodyCell} text-right text-muted tabular-nums`}>
                        {Number(p.discount) > 0 ? formatBRL(p.discount) : '–'}
                      </td>
                      <td className={`${bodyCell} text-right font-semibold tabular-nums`}>{formatBRL(p.amount)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <Pagination meta={query.data.meta} onPage={(n) => setParams({ page: String(n) })} />
          </>
        )}
      </Card>

      {selected && <PurchaseDetail purchase={selected} onClose={() => setSelected(null)} />}
    </div>
  )
}
