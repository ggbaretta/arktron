import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api/client'
import type { CustomerSort, DateRange, ProductSort } from '../api/types'
import { BarChartCard } from '../components/BarChartCard'
import { Card } from '../components/Card'
import { DateRangeFilter } from '../components/DateRangeFilter'
import { Pagination } from '../components/Pagination'
import { SortHeader } from '../components/SortHeader'
import { StatCard } from '../components/StatCard'
import { Empty, ErrorState, Loading } from '../components/States'
import { formatBRL, formatCpf, formatInteger } from '../lib/format'
import { useSearchParamsState } from '../lib/useSearchParamsState'

const RANGE_KEYS = ['date_from', 'date_to'] as const

export function DashboardPage() {
  const [range, setRange] = useSearchParamsState(RANGE_KEYS)

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold">Visão geral</h1>
          <p className="text-sm text-slate-500">Indicadores das compras no período selecionado.</p>
        </div>
        <DateRangeFilter value={range} onChange={(r) => setRange({ date_from: r.date_from, date_to: r.date_to })} />
      </div>

      <SummaryCards range={range} />

      <div className="grid gap-6 lg:grid-cols-2">
        <TopCustomersChart range={range} />
        <TopProductsChart range={range} />
      </div>

      <div className="grid gap-6 xl:grid-cols-2">
        <CustomersTable range={range} />
        <ProductsTable range={range} />
      </div>
    </div>
  )
}

function SummaryCards({ range }: { range: DateRange }) {
  const query = useQuery({ queryKey: ['summary', range], queryFn: ({ signal }) => api.summary(range, signal) })

  if (query.isPending) return <Loading />
  if (query.isError) return <ErrorState error={query.error} onRetry={() => query.refetch()} />

  const s = query.data
  return (
    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <StatCard label="Compras" value={formatInteger(s.purchases_count)} />
      <StatCard label="Valor total" value={formatBRL(s.purchases_total)} />
      <StatCard label="Ticket médio" value={formatBRL(s.purchases_average)} hint="Valor médio por compra" />
      <StatCard label="Unidades vendidas" value={formatInteger(s.units_sold)} />
      <StatCard label="Descontos" value={formatBRL(s.discounts_total)} />
      <StatCard label="Desconto médio" value={formatBRL(s.discounts_average)} hint="Por compra" />
      <StatCard label="Valor em produtos" value={formatBRL(s.products_total)} hint="Soma de quantidade × preço" />
      <StatCard label="Preço médio de produto" value={formatBRL(s.products_average_unit_price)} hint="Por unidade vendida" />
    </div>
  )
}

function TopCustomersChart({ range }: { range: DateRange }) {
  const query = useQuery({
    queryKey: ['customers-top', range],
    queryFn: ({ signal }) => api.customerReport(range, '-total', 1, 10, signal),
  })
  if (query.isPending) return <Card title="Top 10 clientes por valor"><Loading /></Card>
  if (query.isError) return <Card title="Top 10 clientes por valor"><ErrorState error={query.error} /></Card>
  return (
    <BarChartCard
      title="Top 10 clientes por valor"
      data={query.data.data.map((r) => ({
        label: r.customer.name,
        value: Number(r.total),
        detail: `${r.purchases_count} compra(s) · média ${formatBRL(r.average)}`,
      }))}
    />
  )
}

function TopProductsChart({ range }: { range: DateRange }) {
  const query = useQuery({
    queryKey: ['products-top', range],
    queryFn: ({ signal }) => api.productReport(range, '-total', 1, 10, signal),
  })
  if (query.isPending) return <Card title="Top 10 produtos por valor"><Loading /></Card>
  if (query.isError) return <Card title="Top 10 produtos por valor"><ErrorState error={query.error} /></Card>
  return (
    <BarChartCard
      title="Top 10 produtos por valor"
      data={query.data.data.map((r) => ({
        label: r.product,
        value: Number(r.total),
        detail: `${formatInteger(r.units)} un. · média ${formatBRL(r.average_per_purchase)} por compra`,
      }))}
    />
  )
}

const th = 'px-3 py-2 font-medium'
const td = 'px-3 py-2'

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
    <Card title="Compras por cliente">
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
              <thead className="border-b border-slate-200 text-slate-500">
                <tr>
                  <th className={`${th} text-left`}>Cliente</th>
                  <SortHeader label="Compras" sortKey="purchases_count" sort={sort} onSort={onSort} />
                  <SortHeader label="Total" sortKey="total" sort={sort} onSort={onSort} />
                  <SortHeader label="Média" sortKey="average" sort={sort} onSort={onSort} />
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {query.data.data.map((r) => (
                  <tr key={r.customer.cpf}>
                    <td className={td}>
                      <div className="font-medium">{r.customer.name}</div>
                      <div className="text-xs text-slate-500">
                        {r.customer.email} · {formatCpf(r.customer.cpf)}
                      </div>
                    </td>
                    <td className={`${td} text-right tabular-nums`}>{r.purchases_count}</td>
                    <td className={`${td} text-right tabular-nums`}>{formatBRL(r.total)}</td>
                    <td className={`${td} text-right tabular-nums`}>{formatBRL(r.average)}</td>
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
    <Card title="Compras por produto">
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
              <thead className="border-b border-slate-200 text-slate-500">
                <tr>
                  <th className={`${th} text-left`}>Produto</th>
                  <SortHeader label="Unidades" sortKey="units" sort={sort} onSort={onSort} />
                  <th className={`${th} text-right`}>Compras</th>
                  <SortHeader label="Total" sortKey="total" sort={sort} onSort={onSort} />
                  <th className={`${th} text-right`}>Média por compra</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {query.data.data.map((r) => (
                  <tr key={r.product}>
                    <td className={`${td} font-medium`}>{r.product}</td>
                    <td className={`${td} text-right tabular-nums`}>{formatInteger(r.units)}</td>
                    <td className={`${td} text-right tabular-nums`}>{r.purchases_count}</td>
                    <td className={`${td} text-right tabular-nums`}>{formatBRL(r.total)}</td>
                    <td className={`${td} text-right tabular-nums`}>{formatBRL(r.average_per_purchase)}</td>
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
