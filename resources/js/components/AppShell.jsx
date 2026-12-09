function getInitials(name) {
    return String(name ?? '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

function CartIcon({ className = 'size-7' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 3h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20.5 7H6" />
            <circle cx="9" cy="20" r="1.4" />
            <circle cx="18" cy="20" r="1.4" />
        </svg>
    );
}

function DashboardIcon({ className = 'size-4' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <rect x="3" y="3" width="7" height="9" rx="1.5" />
            <rect x="14" y="3" width="7" height="5" rx="1.5" />
            <rect x="14" y="12" width="7" height="9" rx="1.5" />
            <rect x="3" y="16" width="7" height="5" rx="1.5" />
        </svg>
    );
}

function StoreIcon({ className = 'size-4' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4 9h16v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9Z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 9l1.5-5h15L21 9M9 20v-6h6v6" />
        </svg>
    );
}

function LogoutIcon({ className = 'size-4' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15 12H4m4-4-4 4 4 4" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M10 4h9a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-9" />
        </svg>
    );
}

export default function AppShell({ user, csrfToken, activePage, children }) {
    const isAdmin = user?.role === 'admin';

    const navItems = isAdmin
        ? [{ key: 'admin', href: '/admin/dashboard', label: 'Dashboard', icon: DashboardIcon }]
        : [{ key: 'pos', href: '/', label: 'Kasir', icon: StoreIcon }];

    return (
        <>
            <div className="pointer-events-none fixed inset-0 z-0 overflow-hidden bg-ink" aria-hidden="true">
                <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_115%,rgba(255,255,255,0.13),rgba(255,255,255,0.03)_38%,transparent_72%)]" />
                <div className="absolute inset-0 opacity-60 bg-[repeating-linear-gradient(115deg,rgba(255,255,255,0.05)_0px,rgba(255,255,255,0.05)_1px,transparent_1px,transparent_64px)]" />
                <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_35%,transparent_18%,rgba(0,0,0,0.72)_100%)]" />
            </div>

            <div className="relative z-10 mx-auto flex min-h-screen w-full max-w-[1500px] flex-col px-4 py-4 sm:px-6 lg:px-8">
                <header className="glass-panel overflow-hidden">
                    <div className="flex flex-col gap-4 px-5 py-5 sm:px-7 lg:flex-row lg:items-center lg:justify-between">
                        <div className="flex items-center gap-4">
                            <div className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-accent to-accent-strong text-ink shadow-lg shadow-accent/30 ring-1 ring-white/20">
                                <CartIcon />
                            </div>
                            <div className="min-w-0">
                                <p className="text-xs font-semibold uppercase tracking-[0.22em] text-accent-strong">Koperasi Kampus</p>
                                <h1 className="mt-1 text-xl font-bold tracking-tight text-mist sm:text-2xl">
                                    {activePage === 'admin' ? 'Dashboard SIVEN' : 'Kasir SIVEN'}
                                </h1>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                            <nav className="flex items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] p-1 shadow-sm shadow-line/5" aria-label="Navigasi utama">
                                {navItems.map((item) => {
                                    const Icon = item.icon;
                                    const isActive = item.key === activePage;

                                    return (
                                        <a
                                            key={item.key}
                                            href={item.href}
                                            aria-current={isActive ? 'page' : undefined}
                                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-semibold transition ${
                                                isActive
                                                    ? 'bg-linear-to-br from-accent to-accent-strong text-ink shadow-md shadow-accent/25'
                                                    : 'text-mist/60 hover:bg-white/10 hover:text-mist'
                                            }`}
                                        >
                                            <Icon className="size-4" />
                                            {item.label}
                                        </a>
                                    );
                                })}
                            </nav>

                            <div className="flex items-center gap-2.5 rounded-full border border-white/10 bg-white/[0.04] py-1.5 pl-1.5 pr-3 shadow-sm shadow-line/5">
                                <span className="flex size-8 items-center justify-center rounded-full bg-linear-to-br from-accent to-accent-strong text-xs font-bold text-ink ring-1 ring-white/20">
                                    {getInitials(user?.name)}
                                </span>
                                <span className="hidden min-w-0 leading-none sm:block">
                                    <span className="block max-w-36 truncate text-xs font-semibold text-mist">{user?.name ?? 'Pengguna'}</span>
                                    <span className="mt-1 block text-[10px] uppercase tracking-wider text-accent-strong/80">{user?.role ?? 'kasir'}</span>
                                </span>
                            </div>

                            <form method="POST" action="/logout">
                                <input type="hidden" name="_token" value={csrfToken} />
                                <button
                                    type="submit"
                                    className="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.04] px-3.5 py-2 text-xs font-semibold text-mist/65 shadow-sm shadow-line/5 transition hover:border-rose-300/70 hover:bg-rose-500/10 hover:text-rose-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/25"
                                >
                                    <LogoutIcon />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main className="mt-5 flex-1">{children}</main>

                <footer className="mt-6 pb-2 text-center text-xs text-mist/35">
                    Smart Koperasi System &middot; Laravel 13 &middot; Integritas transaksi ACID
                </footer>
            </div>
        </>
    );
}
