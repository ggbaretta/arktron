import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api, ApiError } from '../api/client'
import type { Purchase, PurchaseSort } from '../api/types'
import { Card } from '../components/Card'
import { Pagination } from '../components/Pagination'
import { PurchaseDetail } from '../components/PurchaseDetail'
import { PurchaseFilters } from '../components/PurchaseFilters'
import { FILTER_KEYS, type FilterValues } from '../lib/purchaseFilters'
import { SortHeader } from '../components/SortHeader'
import { Empty, ErrorState, Loading } from '../components/States'
import { formatBRL, formatDateTime } from '../lib/format'
import { useSearchParamsState } from '../lib/useSearchParamsState'

const URL_KEYS = [...FILTER_KEYS, 'sort', 'page'] as const
const SORTS: PurchaseSort[] = ['purchased_at', '-purchased_at', 'amount', '-amount']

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
      <div>
        <h1 className="text-2xl font-semibold">Compras</h1>
        <p className="text-sm text-slate-500">Busque por código, cliente, data ou valor.</p>
      </div>

      <Card>
        {/* key forces the form to reset when the URL changes (e.g. back button) */}
        <PurchaseFilters key={JSON.stringify(filters)} initial={filters} onSubmit={applyFilters} errors={fieldErrors} />
      </Card>

      <Card title={query.data ? `${query.data.meta.total} compra(s) encontrada(s)` : 'Resultados'}>
        {query.isPending ? (
          <Loading />
        ) : query.isError ? (
          <ErrorState error={query.error} />
        ) : query.data.data.length === 0 ? (
          <Empty label="Nenhuma compra encontrada para esses filtros." />
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead className="border-b border-slate-200 text-slate-500">
                  <tr>
                    <th className="px-3 py-2 text-left font-medium">Referência</th>
                    <SortHeader label="Data" sortKey="purchased_at" sort={sort} onSort={(s) => setParams({ sort: s, page: undefined })} align="left" />
                    <th className="px-3 py-2 text-left font-medium">Cliente</th>
                    <th className="px-3 py-2 text-right font-medium">Itens</th>
                    <th className="px-3 py-2 text-right font-medium">Desconto</th>
                    <SortHeader label="Valor" sortKey="amount" sort={sort} onSort={(s) => setParams({ sort: s, page: undefined })} />
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {query.data.data.map((p) => (
                    <tr
                      key={p.reference}
                      tabIndex={0}
                      onClick={() => setSelected(p)}
                      onKeyDown={(e) => e.key === 'Enter' && setSelected(p)}
                      className="cursor-pointer hover:bg-slate-50 focus:bg-slate-50 focus:outline-none"
                    >
                      <td className="px-3 py-2 font-mono text-xs">
                        {p.reference}
                        {p.source === 'woocommerce' && (
                          <span className="ml-2 rounded bg-violet-50 px-1.5 py-0.5 font-sans text-[10px] font-medium text-violet-700">Woo</span>
                        )}
                      </td>
                      <td className="px-3 py-2 tabular-nums">{formatDateTime(p.purchased_at)}</td>
                      <td className="px-3 py-2">
                        <div className="font-medium">{p.customer.name}</div>
                        <div className="text-xs text-slate-500">{p.customer.email}</div>
                      </td>
                      <td className="px-3 py-2 text-right tabular-nums">{p.items.reduce((n, i) => n + i.quantity, 0)}</td>
                      <td className="px-3 py-2 text-right tabular-nums text-slate-600">{formatBRL(p.discount)}</td>
                      <td className="px-3 py-2 text-right font-medium tabular-nums">{formatBRL(p.amount)}</td>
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
