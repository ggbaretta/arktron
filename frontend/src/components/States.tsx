import { ApiError } from '../api/client'

/** Placeholder rows; `rows` approximates the height of the content, so the page does not jump when it arrives. */
export function Loading({ label = 'Carregando…', rows = 6 }: { label?: string; rows?: number }) {
  return (
    <div role="status" className="space-y-3 p-5">
      <span className="sr-only">{label}</span>
      {Array.from({ length: rows }, (_, i) => (
        <div key={i} className="h-9 animate-pulse rounded-lg bg-canvas" />
      ))}
    </div>
  )
}

export function ErrorState({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const message =
    error instanceof ApiError
      ? error.status === 422
        ? 'Filtros inválidos. Revise os campos destacados.'
        : `Não foi possível carregar os dados (${error.status}).`
      : 'Não foi possível conectar à API.'
  return (
    <div role="alert" className="m-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
      {message}
      {onRetry && (
        <button onClick={onRetry} className="ml-3 font-medium underline">
          Tentar novamente
        </button>
      )}
    </div>
  )
}

export function Empty({ label = 'Nenhum resultado encontrado.' }: { label?: string }) {
  return <div className="px-5 py-14 text-center text-sm text-muted">{label}</div>
}
