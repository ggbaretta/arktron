import { useEffect } from 'react'
import type { Purchase } from '../api/types'
import { formatBRL, formatCpf, formatDateTime } from '../lib/format'

const SOURCE_LABEL: Record<Purchase['source'], string> = { api: 'API', woocommerce: 'WooCommerce' }

export function PurchaseDetail({ purchase, onClose }: { purchase: Purchase; onClose: () => void }) {
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [onClose])

  return (
    <div className="fixed inset-0 z-20 flex justify-end bg-slate-900/30" onClick={onClose}>
      <aside
        role="dialog"
        aria-modal="true"
        aria-labelledby="purchase-detail-title"
        className="h-full w-full max-w-lg overflow-y-auto bg-white p-6 shadow-xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-start justify-between">
          <div>
            <h2 id="purchase-detail-title" className="text-lg font-semibold">
              Compra {purchase.reference}
            </h2>
            <p className="text-sm text-slate-500">
              {formatDateTime(purchase.purchased_at)} · origem {SOURCE_LABEL[purchase.source]}
            </p>
          </div>
          <button onClick={onClose} className="rounded-md px-2 py-1 text-slate-500 hover:bg-slate-100" aria-label="Fechar">
            ✕
          </button>
        </div>

        <section className="mt-6">
          <h3 className="text-xs font-medium uppercase tracking-wide text-slate-500">Cliente</h3>
          <p className="mt-1 font-medium">{purchase.customer.name}</p>
          <p className="text-sm text-slate-600">{purchase.customer.email}</p>
          <p className="text-sm text-slate-600">CPF {formatCpf(purchase.customer.cpf)}</p>
        </section>

        <section className="mt-6">
          <h3 className="text-xs font-medium uppercase tracking-wide text-slate-500">Produtos</h3>
          <table className="mt-2 w-full text-sm">
            <thead className="text-slate-500">
              <tr className="border-b border-slate-200">
                <th className="py-2 text-left font-medium">Produto</th>
                <th className="py-2 text-right font-medium">Qtd.</th>
                <th className="py-2 text-right font-medium">Unitário</th>
                <th className="py-2 text-right font-medium">Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {purchase.items.map((item, i) => (
                <tr key={i}>
                  <td className="py-2">{item.name}</td>
                  <td className="py-2 text-right tabular-nums">{item.quantity}</td>
                  <td className="py-2 text-right tabular-nums">{formatBRL(item.unit_price)}</td>
                  <td className="py-2 text-right tabular-nums">{formatBRL(item.total)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>

        <dl className="mt-6 space-y-1 text-sm">
          <Row label="Total dos produtos" value={formatBRL(purchase.items_total)} />
          <Row label="Descontos" value={`− ${formatBRL(purchase.discount)}`} />
          <Row label="Valor da compra" value={formatBRL(purchase.amount)} strong />
        </dl>

        {purchase.notes && (
          <section className="mt-6">
            <h3 className="text-xs font-medium uppercase tracking-wide text-slate-500">Observações</h3>
            <p className="mt-1 whitespace-pre-line text-sm text-slate-700">{purchase.notes}</p>
          </section>
        )}
      </aside>
    </div>
  )
}

function Row({ label, value, strong }: { label: string; value: string; strong?: boolean }) {
  return (
    <div className={`flex justify-between ${strong ? 'border-t border-slate-200 pt-2 font-semibold' : 'text-slate-600'}`}>
      <dt>{label}</dt>
      <dd className="tabular-nums">{value}</dd>
    </div>
  )
}
