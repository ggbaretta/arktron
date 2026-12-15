import { X } from 'lucide-react'
import { useEffect, useRef } from 'react'
import type { Purchase } from '../api/types'
import { formatBRL, formatCpf, formatDateTime } from '../lib/format'
import { SourceBadge } from './SourceBadge'

export function PurchaseDetail({ purchase, onClose }: { purchase: Purchase; onClose: () => void }) {
  const closeButton = useRef<HTMLButtonElement>(null)

  // Moves the focus into the panel and gives it back to the row when the panel closes.
  useEffect(() => {
    const opener = document.activeElement as HTMLElement | null
    closeButton.current?.focus()
    return () => opener?.focus()
  }, [])

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [onClose])

  return (
    <div className="fixed inset-0 z-20 flex animate-fade justify-end bg-sidebar/50" onClick={onClose}>
      <aside
        role="dialog"
        aria-modal="true"
        aria-labelledby="purchase-detail-title"
        className="h-full w-full max-w-lg animate-slide overflow-y-auto bg-white p-6 shadow-2xl sm:p-8"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-start justify-between gap-4">
          <div>
            <h2 id="purchase-detail-title" className="text-2xl font-semibold tracking-tight">
              Compra {purchase.reference}
            </h2>
            <p className="mt-1 flex items-center gap-2 text-sm text-muted">
              {formatDateTime(purchase.purchased_at)} <SourceBadge source={purchase.source} />
            </p>
          </div>
          <button
            ref={closeButton}
            type="button"
            onClick={onClose}
            className="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-line text-muted transition-colors hover:bg-canvas hover:text-ink"
            aria-label="Fechar"
          >
            <X aria-hidden className="size-4" />
          </button>
        </div>

        <section className="mt-8">
          <h3 className="text-sm font-medium text-muted">Cliente</h3>
          <p className="mt-1 text-lg font-semibold">{purchase.customer.name}</p>
          <p className="text-sm text-muted">{purchase.customer.email}</p>
          <p className="text-sm text-muted">CPF {formatCpf(purchase.customer.cpf)}</p>
        </section>

        <section className="mt-8">
          <h3 className="text-sm font-medium text-muted">Produtos</h3>
          <table className="mt-2 w-full text-sm">
            <thead className="text-muted">
              <tr className="border-b border-line">
                <th className="py-2 text-left font-medium">Produto</th>
                <th className="py-2 text-right font-medium">Qtd.</th>
                <th className="py-2 text-right font-medium">Unitário</th>
                <th className="py-2 text-right font-medium">Total</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-line">
              {purchase.items.map((item, i) => (
                <tr key={i}>
                  <td className="py-3 font-semibold">{item.name}</td>
                  <td className="whitespace-nowrap py-3 pl-3 text-right tabular-nums">{item.quantity}</td>
                  <td className="whitespace-nowrap py-3 pl-3 text-right tabular-nums">{formatBRL(item.unit_price)}</td>
                  <td className="whitespace-nowrap py-3 pl-3 text-right tabular-nums">{formatBRL(item.total)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>

        <dl className="mt-6 space-y-2 rounded-xl bg-canvas p-5 text-sm">
          <Row label="Total dos produtos" value={formatBRL(purchase.items_total)} />
          <Row label="Descontos" value={Number(purchase.discount) > 0 ? `− ${formatBRL(purchase.discount)}` : '–'} />
          <Row label="Valor da compra" value={formatBRL(purchase.amount)} strong />
        </dl>

        {purchase.notes && (
          <section className="mt-8">
            <h3 className="text-sm font-medium text-muted">Observações</h3>
            <p className="mt-1 whitespace-pre-line text-sm text-ink">{purchase.notes}</p>
          </section>
        )}
      </aside>
    </div>
  )
}

function Row({ label, value, strong }: { label: string; value: string; strong?: boolean }) {
  return (
    <div className={`flex justify-between ${strong ? 'border-t border-line pt-3 text-lg font-semibold text-ink' : 'text-muted'}`}>
      <dt>{label}</dt>
      <dd className="tabular-nums">{value}</dd>
    </div>
  )
}
