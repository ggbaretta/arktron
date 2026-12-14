import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { PurchaseFilters } from './PurchaseFilters'

describe('PurchaseFilters', () => {
  it('submits only the filled fields', async () => {
    const onSubmit = vi.fn()
    render(<PurchaseFilters initial={{}} onSubmit={onSubmit} />)

    await userEvent.type(screen.getByLabelText('Nome do cliente'), 'maria')
    await userEvent.type(screen.getByLabelText('Valor mínimo'), '100')
    await userEvent.click(screen.getByRole('button', { name: 'Buscar' }))

    expect(onSubmit).toHaveBeenCalledWith({ customer_name: 'maria', amount_min: '100' })
  })

  it('accepts comma as decimal separator', async () => {
    const onSubmit = vi.fn()
    render(<PurchaseFilters initial={{}} onSubmit={onSubmit} />)

    await userEvent.type(screen.getByLabelText('Valor máximo'), '1.250,50')
    await userEvent.click(screen.getByRole('button', { name: 'Buscar' }))

    expect(onSubmit).toHaveBeenCalledWith({ amount_max: '1250.50' })
  })

  it('starts from the initial values and clears them', async () => {
    const onSubmit = vi.fn()
    render(<PurchaseFilters initial={{ reference: 'WC-17' }} onSubmit={onSubmit} />)

    expect(screen.getByLabelText('Código de referência')).toHaveValue('WC-17')
    await userEvent.click(screen.getByRole('button', { name: 'Limpar' }))

    expect(onSubmit).toHaveBeenCalledWith({})
  })

  it('shows field errors from the API', () => {
    render(<PurchaseFilters initial={{}} onSubmit={() => {}} errors={{ customer_cpf: ['The customer cpf is not a valid CPF.'] }} />)

    expect(screen.getByText('CPF inválido.')).toBeInTheDocument()
  })
})
