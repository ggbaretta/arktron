/** Mirrors the JSON returned by the Laravel API (money is always a decimal string). */

export interface PurchaseItem {
  name: string
  quantity: number
  unit_price: string
  total: string
}

export interface Purchase {
  reference: string
  purchased_at: string
  amount: string
  discount: string
  items_total: string
  notes: string | null
  source: 'api' | 'woocommerce'
  customer: { name: string; email: string; cpf: string }
  items: PurchaseItem[]
}

export interface Summary {
  purchases_count: number
  purchases_total: string
  purchases_average: string
  discounts_total: string
  discounts_average: string
  products_total: string
  products_average_unit_price: string
  units_sold: number
}

export interface CustomerReportRow {
  customer: { name: string; email: string; cpf: string }
  purchases_count: number
  total: string
  average: string
}

export interface ProductReportRow {
  product: string
  units: number
  purchases_count: number
  total: string
  average_per_purchase: string
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number; from: number | null; to: number | null }
}

export interface DateRange {
  date_from?: string
  date_to?: string
}

export type CustomerSort = 'total' | '-total' | 'purchases_count' | '-purchases_count' | 'average' | '-average'
export type ProductSort = 'total' | '-total' | 'units' | '-units'
export type PurchaseSort = 'purchased_at' | '-purchased_at' | 'amount' | '-amount'

export interface PurchaseSearchParams extends DateRange {
  reference?: string
  customer_name?: string
  customer_email?: string
  customer_cpf?: string
  amount_min?: string
  amount_max?: string
  sort?: PurchaseSort
  page?: number
  per_page?: number
}
