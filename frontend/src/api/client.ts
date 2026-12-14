import type {
  CustomerReportRow,
  CustomerSort,
  DateRange,
  Paginated,
  ProductReportRow,
  ProductSort,
  Purchase,
  PurchaseSearchParams,
  Summary,
} from './types'

const BASE_URL = import.meta.env.VITE_API_URL ?? '/api/v1'

export class ApiError extends Error {
  readonly status: number
  readonly fieldErrors: Record<string, string[]>

  constructor(status: number, message: string, fieldErrors: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.fieldErrors = fieldErrors
  }
}

type Query = Record<string, string | number | undefined>

function toQueryString(params: Query): string {
  const search = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== '') search.set(key, String(value))
  }
  const qs = search.toString()
  return qs ? `?${qs}` : ''
}

async function get<T>(path: string, params: Query = {}, signal?: AbortSignal): Promise<T> {
  const response = await fetch(`${BASE_URL}${path}${toQueryString(params)}`, {
    headers: { Accept: 'application/json' },
    signal,
  })
  const body = await response.json().catch(() => ({}))
  if (!response.ok) {
    throw new ApiError(response.status, body.message ?? `Erro ${response.status}`, body.errors ?? {})
  }
  return body as T
}

export const api = {
  summary: (range: DateRange, signal?: AbortSignal) => get<Summary>('/reports/summary', { ...range }, signal),

  customerReport: (range: DateRange, sort: CustomerSort, page = 1, perPage = 10, signal?: AbortSignal) =>
    get<Paginated<CustomerReportRow>>('/reports/customers', { ...range, sort, page, per_page: perPage }, signal),

  productReport: (range: DateRange, sort: ProductSort, page = 1, perPage = 10, signal?: AbortSignal) =>
    get<Paginated<ProductReportRow>>('/reports/products', { ...range, sort, page, per_page: perPage }, signal),

  searchPurchases: (params: PurchaseSearchParams, signal?: AbortSignal) =>
    get<Paginated<Purchase>>('/purchases', { ...params }, signal),

  purchase: (reference: string, signal?: AbortSignal) =>
    get<{ data: Purchase }>(`/purchases/${encodeURIComponent(reference)}`, {}, signal).then((r) => r.data),
}
