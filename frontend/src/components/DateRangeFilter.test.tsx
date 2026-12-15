import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it } from 'vitest'
import type { DateRange } from '../api/types'
import { DateRangeFilter } from './DateRangeFilter'

function Harness({ initial = {} }: { initial?: DateRange }) {
  const [range, setRange] = useState<DateRange>(initial)
  return <DateRangeFilter value={range} onChange={setRange} />
}

const pressed = () => screen.getAllByRole('button', { pressed: true }).map((b) => b.textContent)

describe('DateRangeFilter', () => {
  it('marks "Tudo" when there is no range', () => {
    render(<Harness />)
    expect(pressed()).toEqual(['Tudo'])
  })

  it('marks the preset that was chosen', async () => {
    render(<Harness />)
    await userEvent.click(screen.getByRole('button', { name: '30 dias' }))
    expect(pressed()).toEqual(['30 dias'])
  })

  it('marks no preset for a custom range', () => {
    render(<Harness initial={{ date_from: '2020-01-01', date_to: '2020-01-31' }} />)
    expect(screen.queryAllByRole('button', { pressed: true })).toEqual([])
  })
})
