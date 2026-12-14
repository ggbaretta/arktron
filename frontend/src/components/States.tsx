import { ApiError } from '../api/client'

export function Loading({ label = 'Carregando…' }: { label?: string }) {
  return (
    <div role="status" className="py-10 text-center text-sm text-slate-500">
      {label}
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
    <div role="alert" className="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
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
  return <div className="py-10 text-center text-sm text-slate-500">{label}</div>
}
