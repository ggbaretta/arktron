import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router'
import { afterEach, expect, it, vi } from 'vitest'
import { PurchasesPage } from './PurchasesPage'

const purchase = {
  reference: 'PED-1',
  source: 'api',
  purchased_at: '2026-12-10T17:30:00Z',
  customer: { name: 'Maria Silva', email: 'maria@example.com', cpf: '52998224725' },
  items: [{ name: 'Boné', quantity: 1, unit_price: '50.00', total: '50.00' }],
  items_total: '50.00',
  discount: '0.00',
  amount: '50.00',
  notes: null,
}

afterEach(() => vi.unstubAllGlobals())

it('opens a purchase with Enter and gives the focus back to the row on Escape', async () => {
  const body = { data: [purchase], meta: { current_page: 1, last_page: 1, per_page: 20, total: 1, from: 1, to: 1 } }
  vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(body), { headers: { 'Content-Type': 'application/json' } })))
  const user = userEvent.setup()
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter>
        <PurchasesPage />
      </MemoryRouter>
    </QueryClientProvider>,
  )

  const row = (await screen.findByText('Maria Silva')).closest('tr')!
  row.focus()
  await user.keyboard('{Enter}')
  expect(screen.getByRole('dialog', { name: 'Compra PED-1' })).toBeInTheDocument()
  expect(screen.getByRole('button', { name: 'Fechar' })).toHaveFocus()

  await user.keyboard('{Escape}')
  expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  expect(row).toHaveFocus()
})
