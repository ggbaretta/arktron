import { useCallback, useMemo } from 'react'
import { useSearchParams } from 'react-router'

/** Keeps a flat string record in the URL query string, so filters survive reloads and can be shared. */
export function useSearchParamsState<K extends string>(keys: readonly K[]) {
  const [searchParams, setSearchParams] = useSearchParams()

  const values = useMemo(() => {
    const out = {} as Partial<Record<K, string>>
    for (const key of keys) {
      const v = searchParams.get(key)
      if (v) out[key] = v
    }
    return out
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [searchParams, keys.join(',')])

  const update = useCallback(
    (patch: Partial<Record<K, string | undefined>>) => {
      setSearchParams((prev) => {
        const next = new URLSearchParams(prev)
        for (const [key, value] of Object.entries(patch) as [K, string | undefined][]) {
          if (value) next.set(key, value)
          else next.delete(key)
        }
        return next
      })
    },
    [setSearchParams],
  )

  return [values, update] as const
}
