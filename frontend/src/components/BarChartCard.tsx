import { Bar, BarChart, CartesianGrid, LabelList, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import { formatBRL, formatCompactBRL } from '../lib/format'
import { Card } from './Card'
import { Empty } from './States'

export interface BarDatum {
  label: string
  value: number
  detail?: string
}

// Single series: one hue, no legend (title names it). Thin bars, rounded data end, value at the tip.
const SERIES = '#257de0'
const BAR_SIZE = 18
const ROW_HEIGHT = 34

function ChartTooltip({ active, payload }: { active?: boolean; payload?: { payload: BarDatum }[] }) {
  if (!active || !payload?.length) return null
  const d = payload[0].payload
  return (
    <div className="rounded-md border border-slate-200 bg-white px-3 py-2 text-xs shadow-md">
      <div className="font-medium text-slate-900">{d.label}</div>
      <div className="tabular-nums text-slate-700">{formatBRL(d.value)}</div>
      {d.detail && <div className="text-slate-500">{d.detail}</div>}
    </div>
  )
}

export function BarChartCard({ title, data }: { title: string; data: BarDatum[] }) {
  return (
    <Card title={title}>
      {data.length === 0 ? (
        <Empty label="Sem compras no período." />
      ) : (
        <ResponsiveContainer width="100%" height={data.length * ROW_HEIGHT + 30}>
          <BarChart data={data} layout="vertical" margin={{ top: 0, right: 90, bottom: 0, left: 0 }}>
            <CartesianGrid horizontal={false} stroke="#e2e8f0" strokeWidth={1} />
            <XAxis
              type="number"
              tickFormatter={formatCompactBRL}
              tick={{ fontSize: 11, fill: '#64748b' }}
              axisLine={false}
              tickLine={false}
            />
            <YAxis
              type="category"
              dataKey="label"
              width={150}
              tick={{ fontSize: 12, fill: '#334155' }}
              axisLine={{ stroke: '#cbd5e1' }}
              tickLine={false}
            />
            <Tooltip content={<ChartTooltip />} cursor={{ fill: '#f1f5f9' }} />
            <Bar dataKey="value" fill={SERIES} barSize={BAR_SIZE} radius={[0, 4, 4, 0]} isAnimationActive={false}>
              <LabelList
                dataKey="value"
                position="right"
                formatter={(v: unknown) => formatBRL(Number(v))}
                style={{ fontSize: 11, fill: '#334155' }}
              />
            </Bar>
          </BarChart>
        </ResponsiveContainer>
      )}
    </Card>
  )
}
