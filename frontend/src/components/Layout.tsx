import { LayoutDashboard, ShoppingCart } from 'lucide-react'
import { NavLink, Outlet } from 'react-router'

const LINKS = [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/compras', label: 'Compras', icon: ShoppingCart },
]

/** Sidebar on large screens, top bar on small ones. */
export function Layout() {
  return (
    <div className="min-h-screen">
      <header className="sticky top-0 z-10 flex h-16 items-center justify-between gap-4 bg-sidebar px-4 sm:px-6 lg:fixed lg:inset-y-0 lg:left-0 lg:h-auto lg:w-56 lg:flex-col lg:items-stretch lg:justify-start lg:gap-10 lg:px-4 lg:py-7">
        <div className="flex items-center gap-3 lg:px-2">
          <Mark />
          <span className="text-base font-semibold tracking-tight text-white">Arktron</span>
        </div>
        <nav aria-label="Navegação principal" className="flex gap-1 lg:flex-col">
          {LINKS.map(({ to, label, icon: Icon }) => (
            <NavLink
              key={to}
              to={to}
              end={to === '/'}
              className={({ isActive }) =>
                `flex h-10 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors ${
                  isActive ? 'bg-brand text-white' : 'text-white/75 hover:bg-white/10 hover:text-white'
                }`
              }
            >
              <Icon aria-hidden className="hidden size-4 sm:block" />
              {label}
            </NavLink>
          ))}
        </nav>
      </header>
      <main className="mx-auto max-w-[1440px] px-4 py-7 sm:px-6 sm:py-9 lg:pr-8 lg:pl-64">
        <Outlet />
      </main>
    </div>
  )
}

/** The store's "A", without the circle that would vanish on the sidebar. */
function Mark() {
  return (
    <svg viewBox="12 11 40 41" aria-hidden="true" className="size-7">
      <path
        d="M17 47 32 16l15 31M24.5 37h15"
        fill="none"
        stroke="var(--color-amber)"
        strokeWidth={5.5}
        strokeLinecap="round"
        strokeLinejoin="round"
      />
    </svg>
  )
}
