import { render, screen } from '@testing-library/react'
import { expect, it } from 'vitest'
import { RankingCard } from './RankingCard'

it('draws each bar in proportion to the largest value', () => {
  render(
    <RankingCard
      title="Top"
      subtitle=""
      stale={false}
      items={[
        { label: 'Tênis', value: 200 },
        { label: 'Boné', value: 50 },
      ]}
    />,
  )

  const rows = screen.getAllByRole('listitem')
  expect(rows[0]).toHaveTextContent(/Tênis.*R\$\s200,00/)
  expect(rows[0].querySelector('[data-bar]')).toHaveStyle({ width: '100%' })
  expect(rows[1].querySelector('[data-bar]')).toHaveStyle({ width: '25%' })
})

it('shows a message when there is nothing to rank', () => {
  render(<RankingCard title="Top" subtitle="" stale={false} items={[]} />)
  expect(screen.getByText('Sem compras no período.')).toBeInTheDocument()
})
