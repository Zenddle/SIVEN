<!DOCTYPE html>
<html lang="id" class="h-full bg-ink">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk - {{ config('app.name', 'Smart Koperasi') }}</title>

        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-full bg-ink font-sans text-mist antialiased">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_115%,rgba(255,255,255,0.16),rgba(255,255,255,0.04)_38%,transparent_72%)]"></div>
                <div class="absolute inset-0 opacity-70 bg-[repeating-linear-gradient(115deg,rgba(255,255,255,0.06)_0px,rgba(255,255,255,0.06)_1px,transparent_1px,transparent_72px)]"></div>
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_40%,transparent_20%,rgba(0,0,0,0.72)_100%)]"></div>
            </div>

            <div class="glass-panel relative grid w-full max-w-5xl overflow-hidden lg:grid-cols-[1.05fr_1fr]">
                <section class="relative hidden flex-col justify-between overflow-hidden border-r border-white/10 bg-linear-to-br from-white/[0.07] via-white/[0.03] to-transparent p-10 lg:flex">
                    <div class="pointer-events-none absolute -right-24 top-4 size-72 rounded-full bg-white/[0.06] blur-[100px]" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-32 -left-20 size-80 rounded-full bg-white/[0.04] blur-[110px]" aria-hidden="true"></div>

                    <div class="relative">
                        <div class="flex items-center gap-3">
                            <div class="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-white to-neutral-200 text-ink shadow-lg shadow-accent/30 ring-1 ring-white/50">
                                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20.5 7H6" />
                                    <circle cx="9" cy="20" r="1.4" />
                                    <circle cx="18" cy="20" r="1.4" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-accent-strong">Koperasi Kampus</p>
                                <p class="mt-0.5 text-xl font-bold text-mist">SIVEN</p>
                            </div>
                        </div>

                        <h1 class="mt-12 max-w-sm text-4xl font-light leading-[1.1] tracking-tight text-mist">
                            Satu ruang kerja untuk transaksi yang
                            <span class="text-accent-strong">aman dan konsisten.</span>
                        </h1>
                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-mist/55">
                            Kasir mengelola penjualan. Admin memantau stok dan omzet. Setiap checkout tetap all-or-nothing tanpa inventaris negatif.
                        </p>
                    </div>

                    <div class="relative mt-12 grid gap-3 text-sm text-mist/65">
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 items-center justify-center rounded-full border border-white/20 bg-white/10 text-mist">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                            </span>
                            Transaksi multi-item dengan rollback total
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 items-center justify-center rounded-full border border-white/20 bg-white/10 text-mist">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                            </span>
                            Stok terlindungi dari race condition
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 items-center justify-center rounded-full border border-white/20 bg-white/10 text-mist">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                                </svg>
                            </span>
                            Dashboard admin untuk produk dan riwayat
                        </div>
                    </div>

                    <p class="relative mt-10 text-xs text-mist/35">Smart Koperasi System &middot; Laravel 13</p>
                </section>

                <section class="flex flex-col justify-center bg-white/[0.02] px-6 py-10 sm:px-10 lg:px-12">
                    <div class="mx-auto w-full max-w-sm">
                        <div class="lg:hidden">
                            <div class="flex items-center gap-3">
                                <div class="flex size-11 items-center justify-center rounded-2xl bg-linear-to-br from-white to-neutral-200 text-ink shadow-lg shadow-accent/30 ring-1 ring-white/50">
                                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20.5 7H6" />
                                        <circle cx="9" cy="20" r="1.4" />
                                        <circle cx="18" cy="20" r="1.4" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-accent-strong">Koperasi Kampus</p>
                                    <p class="text-lg font-bold text-mist">SIVEN</p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 lg:mt-0">
                            <p class="text-sm font-semibold text-accent-strong">Selamat datang kembali</p>
                            <h2 class="mt-2 text-2xl font-bold tracking-tight text-mist sm:text-3xl">Masuk ke akun Anda</h2>
                            <p class="mt-2 text-sm leading-relaxed text-mist/50">
                                Gunakan akun kasir atau admin untuk melanjutkan.
                            </p>
                        </div>

                        @if (session('status'))
                            <div class="mt-5 rounded-2xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300" role="status">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mt-5 rounded-2xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-300" role="alert">
                                <p class="font-semibold">Login gagal</p>
                                <ul class="mt-1 list-inside list-disc space-y-0.5 text-rose-300/80">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                            @csrf

                            <div>
                                <label for="email" class="block text-sm font-semibold text-mist/70">Email</label>
                                <div class="relative mt-2">
                                    <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-mist/35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16v12H4z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
                                    </svg>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="username"
                                        placeholder="nama@siven.com"
                                        class="glass-input py-3 pl-10 pr-4 @error('email') glass-input-error @enderror"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="password" class="block text-sm font-semibold text-mist/70">Password</label>
                                <div class="relative mt-2">
                                    <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-mist/35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <rect x="5" y="10" width="14" height="10" rx="2" />
                                        <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3" />
                                    </svg>
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Masukkan password"
                                        class="glass-input py-3 pl-10 pr-4 @error('password') glass-input-error @enderror"
                                    >
                                </div>
                            </div>

                            <label class="flex items-center gap-2.5 text-sm text-mist/55">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    class="size-4 rounded border-white/25 bg-white/10 text-ink focus:ring-accent/30"
                                >
                                Ingat saya di perangkat ini
                            </label>

                            <button type="submit" class="btn-accent w-full py-3.5">
                                Masuk
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                                </svg>
                            </button>
                        </form>

                        <div class="glass-card mt-6 p-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-mist/40">Akun uji coba</p>
                            <div class="mt-3 space-y-2 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-mist/65">Admin</span>
                                    <code class="rounded-lg border border-white/10 bg-white/[0.06] px-2 py-1 text-[11px] text-mist/60">admin@siven.com / password</code>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-mist/65">Kasir</span>
                                    <code class="rounded-lg border border-white/10 bg-white/[0.06] px-2 py-1 text-[11px] text-mist/60">kasir@siven.com / password</code>
                                </div>
                            </div>
                        </div>

                        <p class="mt-6 text-center text-xs text-mist/35">
                            &copy; {{ date('Y') }} Smart Koperasi System
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </body>
</html>
