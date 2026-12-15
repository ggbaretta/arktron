import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { BadgePercent, Banknote, Boxes, CircleDollarSign, Package, ReceiptText, ShoppingCart, Tag } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api/client'
import type { CustomerSort, DateRange, ProductSort } from '../api/types'
import { Card } from '../components/Card'
import { DateRangeFilter } from '../components/DateRangeFilter'
import { PageHeader } from '../components/PageHeader'
import { Pagination } from '../components/Pagination'
import { RankingCard } from '../components/RankingCard'
import { SortHeader } from '../components/SortHeader'
import { StatCard } from '../components/StatCard'
import { Empty, ErrorState, Loading } from '../components/States'
import { formatBRL, formatCpf, formatInteger } from '../lib/format'
import { bodyCell, headCell, headRow } from '../lib/styles'
import { useSearchParamsState } from '../lib/useSearchParamsState'

const RANGE_KEYS = ['date_from', 'date_to'] as const

export function DashboardPage() {
  const [range, setRange] = useSearchParamsState(RANGE_KEYS)

  return (
    <div className="space-y-6">
      <PageHeader title="Visão geral" subtitle="Indicadores das compras no período selecionado.">
        <DateRangeFilter value={range} onChange={(r) => setRange({ date_from: r.date_from, date_to: r.date_to })} />
      </PageHeader>

      <SummarySection range={range} />

      <div className="grid gap-6 xl:grid-cols-2">
        <TopCustomersChart range={range} />
        <TopProductsChart range={range} />
      </div>

      <CustomersTable range={range} />
      <ProductsTable range={range} />
    </div>
  )
}

function SummarySection({ range }: { range: DateRange }) {
  const query = useQuery({
    queryKey: ['summary', range],
    queryFn: ({ signal }) => api.summary(range, signal),
    placeholderData: keepPreviousData,
  })

  if (query.isPending) return <Loading />
  if (query.isError) return <ErrorState error={query.error} onRetry={() => query.refetch()} />

  const s = query.data
  return (
    <div className={`grid grid-cols-2 gap-3 transition-opacity sm:gap-4 xl:grid-cols-4 ${query.isPlaceholderData ? 'opacity-50' : ''}`}>
      <StatCard featured icon={Banknote} label="Valor total" value={formatBRL(s.purchases_total)} hint="Soma das compras" />
      <StatCard icon={ShoppingCart} label="Compras" value={formatInteger(s.purchases_count)} hint="No período" />
      <StatCard icon={ReceiptText} label="Ticket médio" value={formatBRL(s.purchases_average)} hint="Por compra" />
      <StatCard icon={Package} label="Unidades vendidas" value={formatInteger(s.units_sold)} hint="Soma das quantidades" />
      <StatCard icon={BadgePercent} label="Descontos" value={formatBRL(s.discounts_total)} hint="Total concedido" />
      <StatCard icon={CircleDollarSign} label="Desconto médio" value={formatBRL(s.discounts_average)} hint="Por compra" />
      <StatCard icon={Boxes} label="Valor em produtos" value={formatBRL(s.products_total)} hint="Quantidade × preço" />
      <StatCard icon={Tag} label="Preço médio" value={formatBRL(s.products_average_unit_price)} hint="Por unidade vendida" />
    </div>
  )
}

function TopCustomersChart({ range }: { range: DateRange }) {
  const query = useQuery({
    queryKey: ['customers-top', range],
    queryFn: ({ signal }) => api.customerReport(range, '-total', 1, 10, signal),
    placeholderData: keepPreviousData,
  })
  if (query.isPending) return <Card title="Top 10 clientes por valor" subtitle="Soma do valor das compras de cada cliente"><Loading rows={8} /></Card>
  if (query.isError) return <Card title="Top 10 clientes por valor" subtitle="Soma do valor das compras de cada cliente"><ErrorState error={query.error} /></Card>
  return (
    <RankingCard
      title="Top 10 clientes por valor"
      subtitle="Soma do valor das compras de cada cliente"
      stale={query.isPlaceholderData}
      items={query.data.data.map((r) => ({ label: r.customer.name, value: Number(r.total) }))}
    />
  )
}

function TopProductsChart({ range }: { range: DateRange }) {
  const query = useQuery({
    queryKey: ['products-top', range],
    queryFn: ({ signal }) => api.productReport(range, '-total', 1, 10, signal),
    placeholderData: keepPreviousData,
  })
  if (query.isPending) return <Card title="Top 10 produtos por valor" subtitle="Quantidade × preço, sem desconto nem frete"><Loading rows={8} /></Card>
  if (query.isError) return <Card title="Top 10 produtos por valor" subtitle="Quantidade × preço, sem desconto nem frete"><ErrorState error={query.error} /></Card>
  return (
    <RankingCard
      title="Top 10 produtos por valor"
      subtitle="Quantidade × preço, sem desconto nem frete"
      stale={query.isPlaceholderData}
      items={query.data.data.map((r) => ({ label: r.product, value: Number(r.total) }))}
    />
  )
}

function CustomersTable({ range }: { range: DateRange }) {
  const [sort, setSort] = useState<CustomerSort>('-total')
  const [page, setPage] = useState(1)
  const query = useQuery({
    queryKey: ['customers', range, sort, page],
    queryFn: ({ signal }) => api.customerReport(range, sort, page, 10, signal),
    placeholderData: keepPreviousData,
  })
  const onSort = (s: CustomerSort) => {
    setSort(s)
    setPage(1)
  }

  return (
    <Card
      title="Compras por cliente"
      subtitle="Quanto cada cliente comprou"
      badge={query.data && `${formatInteger(query.data.meta.total)} clientes`}
      stale={query.isPlaceholderData}
    >
      {query.isPending ? (
        <Loading />
      ) : query.isError ? (
        <ErrorState error={query.error} />
      ) : query.data.data.length === 0 ? (
        <Empty />
      ) : (
        <>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className={headRow}>
                <tr>
                  <th className={`${headCell} text-left`}>Cliente</th>
                  <SortHeader label="Compras" sortKey="purchases_count" sort={sort} onSort={onSort} />
                  <SortHeader label="Total" sortKey="total" sort={sort} onSort={onSort} />
                  <SortHeader label="Média por compra" sortKey="average" sort={sort} onSort={onSort} />
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {query.data.data.map((r) => (
                  <tr key={r.customer.cpf}>
                    <td className={bodyCell}>
                      <div className="max-w-40 truncate font-medium sm:max-w-none">{r.customer.name}</div>
                      <div className="max-w-40 truncate text-xs text-muted sm:max-w-none">
                        {r.customer.email} · {formatCpf(r.customer.cpf)}
                      </div>
                    </td>
                    <td className={`${bodyCell} text-right tabular-nums`}>{r.purchases_count}</td>
                    <td className={`${bodyCell} text-right font-semibold tabular-nums`}>{formatBRL(r.total)}</td>
                    <td className={`${bodyCell} text-right tabular-nums`}>{formatBRL(r.average)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Pagination meta={query.data.meta} onPage={setPage} />
        </>
      )}
    </Card>
  )
}

function ProductsTable({ range }: { range: DateRange }) {
  const [sort, setSort] = useState<ProductSort>('-total')
  const [page, setPage] = useState(1)
  const query = useQuery({
    queryKey: ['products', range, sort, page],
    queryFn: ({ signal }) => api.productReport(range, sort, page, 10, signal),
    placeholderData: keepPreviousData,
  })
  const onSort = (s: ProductSort) => {
    setSort(s)
    setPage(1)
  }

  return (
    <Card
      title="Compras por produto"
      subtitle="Quanto cada produto vendeu"
      badge={query.data && `${formatInteger(query.data.meta.total)} produtos`}
      stale={query.isPlaceholderData}
    >
      {query.isPending ? (
        <Loading />
      ) : query.isError ? (
        <ErrorState error={query.error} />
      ) : query.data.data.length === 0 ? (
        <Empty />
      ) : (
        <>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className={headRow}>
                <tr>
                  <th className={`${headCell} text-left`}>Produto</th>
                  <SortHeader label="Unidades" sortKey="units" sort={sort} onSort={onSort} />
                  <th className={`${headCell} text-right`}>Compras</th>
                  <SortHeader label="Total" sortKey="total" sort={sort} onSort={onSort} />
                  <th className={`${headCell} text-right`}>Média por compra</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {query.data.data.map((r) => (
                  <tr key={r.product}>
                    <td className={`${bodyCell} font-medium`}>{r.product}</td>
                    <td className={`${bodyCell} text-right tabular-nums`}>{formatInteger(r.units)}</td>
                    <td className={`${bodyCell} text-right tabular-nums`}>{r.purchases_count}</td>
                    <td className={`${bodyCell} text-right font-semibold tabular-nums`}>{formatBRL(r.total)}</td>
                    <td className={`${bodyCell} text-right tabular-nums`}>{formatBRL(r.average_per_purchase)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Pagination meta={query.data.meta} onPage={setPage} />
        </>
      )}
    </Card>
  )
}
