import { describe, expect, it } from 'vitest'
import { formatBRL, formatCpf, formatDateTime, formatCompactBRL } from './format'

// Intl uses non-breaking spaces; normalize for readable assertions.
const plain = (s: string) => s.replace(/ | /g, ' ')

describe('format', () => {
  it('formats decimal strings as BRL', () => {
    expect(plain(formatBRL('1234.5'))).toBe('R$ 1.234,50')
    expect(plain(formatBRL('0.00'))).toBe('R$ 0,00')
  })

  it('formats compact BRL for axes', () => {
    expect(plain(formatCompactBRL(12500))).toBe('R$ 12,5 mil')
  })

  it('formats ISO timestamps in São Paulo time', () => {
    expect(formatDateTime('2026-12-10T17:30:00Z')).toBe('10/12/2026 14:30')
  })

  it('formats cpf digits', () => {
    expect(formatCpf('52998224725')).toBe('529.982.247-25')
    expect(formatCpf('529.982.247-25')).toBe('529.982.247-25')
  })
})
