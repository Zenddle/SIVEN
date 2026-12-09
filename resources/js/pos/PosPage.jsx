import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

import Alert from '../components/Alert';
import AppShell from '../components/AppShell';
import Loader from '../components/Loader';
import Modal from '../components/Modal';
import StatusBadge from '../components/StatusBadge';
import { apiRequest } from '../lib/api';
import { formatCurrency, formatDateTime, toCents } from '../lib/format';

const ALERT_AUTO_DISMISS_MS = 6000;
const PRODUCT_REFRESH_MS = 30000;

function SearchIcon() {
    return (
        <svg className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-mist/35" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path strokeLinecap="round" d="m20 20-3.5-3.5" />
        </svg>
    );
}

function CartIcon({ className = 'size-6' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3 3h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20.5 7H6" />
            <circle cx="9" cy="20" r="1.4" />
            <circle cx="18" cy="20" r="1.4" />
        </svg>
    );
}

export default function PosPage({ user, csrfToken }) {
    const [products, setProducts] = useState([]);
    const [cart, setCart] = useState({});
    const [searchTerm, setSearchTerm] = useState('');
    const [connectionStatus, setConnectionStatus] = useState('loading');
    const [isLoadingProducts, setIsLoadingProducts] = useState(true);
    const [loadError, setLoadError] = useState(null);
    const [alert, setAlert] = useState(null);
    const [isCheckingOut, setIsCheckingOut] = useState(false);
    const [receipt, setReceipt] = useState(null);
    const [historyOpen, setHistoryOpen] = useState(false);
    const [history, setHistory] = useState([]);
    const [isLoadingHistory, setIsLoadingHistory] = useState(false);
    const [historyError, setHistoryError] = useState(null);
    const alertCounter = useRef(0);

    const notify = useCallback((type, message) => {
        alertCounter.current += 1;
        setAlert({ id: alertCounter.current, type, message });
    }, []);

    useEffect(() => {
        if (alert?.type !== 'success') {
            return undefined;
        }

        const currentAlertId = alert.id;
        const timer = window.setTimeout(() => {
            setAlert((current) => (current?.id === currentAlertId ? null : current));
        }, ALERT_AUTO_DISMISS_MS);

        return () => window.clearTimeout(timer);
    }, [alert]);

    const loadProducts = useCallback(async ({ silent = false } = {}) => {
        if (!silent) {
            setIsLoadingProducts(true);
            setLoadError(null);
            setConnectionStatus('loading');
        }

        try {
            const payload = await apiRequest('/api/v1/products');
            const nextProducts = Array.isArray(payload?.data) ? payload.data : [];

            setProducts(nextProducts);
            setCart((currentCart) => {
                const nextCart = {};

                Object.entries(currentCart).forEach(([productId, quantity]) => {
                    const product = nextProducts.find((candidate) => Number(candidate.id) === Number(productId));

                    if (!product || Number(product.stock) <= 0) {
                        return;
                    }

                    nextCart[productId] = Math.min(quantity, Number(product.stock));
                });

                return nextCart;
            });
            setConnectionStatus('online');
        } catch (error) {
            setConnectionStatus('offline');

            if (!silent) {
                setLoadError(error.message);
            }
        } finally {
            if (!silent) {
                setIsLoadingProducts(false);
            }
        }
    }, []);

    useEffect(() => {
        loadProducts();
    }, [loadProducts]);

    useEffect(() => {
        const timer = window.setInterval(() => {
            if (!isCheckingOut) {
                loadProducts({ silent: true });
            }
        }, PRODUCT_REFRESH_MS);

        return () => window.clearInterval(timer);
    }, [isCheckingOut, loadProducts]);

    const cartItems = useMemo(() => {
        return Object.entries(cart)
            .map(([productId, quantity]) => {
                const product = products.find((candidate) => Number(candidate.id) === Number(productId));

                if (!product) {
                    return null;
                }

                return {
                    product,
                    quantity,
                    subtotalCents: toCents(product.price) * quantity,
                };
            })
            .filter(Boolean);
    }, [cart, products]);

    const totalQuantity = useMemo(
        () => cartItems.reduce((total, item) => total + item.quantity, 0),
        [cartItems],
    );

    const totalCents = useMemo(
        () => cartItems.reduce((total, item) => total + item.subtotalCents, 0),
        [cartItems],
    );

    const filteredProducts = useMemo(() => {
        const term = searchTerm.trim().toLowerCase();

        if (!term) {
            return products;
        }

        return products.filter((product) => product.name.toLowerCase().includes(term));
    }, [products, searchTerm]);

    function addToCart(product) {
        const availableStock = Number(product.stock) || 0;
        const currentQuantity = cart[product.id] ?? 0;

        if (availableStock <= 0) {
            notify('warning', `${product.name} sedang habis.`);

            return;
        }

        if (currentQuantity >= availableStock) {
            notify('warning', `Stok ${product.name} hanya ${availableStock}.`);

            return;
        }

        setCart((currentCart) => ({
            ...currentCart,
            [product.id]: (currentCart[product.id] ?? 0) + 1,
        }));
    }

    function updateQuantity(product, nextQuantity) {
        const availableStock = Number(product.stock) || 0;

        if (availableStock <= 0) {
            removeFromCart(product.id);

            return;
        }

        const normalizedQuantity = Math.min(Math.max(Number(nextQuantity) || 1, 1), availableStock);

        setCart((currentCart) => ({ ...currentCart, [product.id]: normalizedQuantity }));
    }

    function removeFromCart(productId) {
        setCart((currentCart) => {
            const nextCart = { ...currentCart };
            delete nextCart[productId];

            return nextCart;
        });
    }

    function buildCheckoutErrorMessage(error) {
        const product = error.payload?.product;

        if (product) {
            return `Stok ${product.name} tidak cukup. Diminta ${product.requested_quantity}, tersedia ${product.available_stock}. Tidak ada stok yang berubah.`;
        }

        return error.message || 'Checkout gagal diproses.';
    }

    async function handleCheckout() {
        if (isCheckingOut || cartItems.length === 0) {
            return;
        }

        setIsCheckingOut(true);

        try {
            const payload = await apiRequest('/api/v1/checkout', {
                method: 'POST',
                body: {
                    items: cartItems.map(({ product, quantity }) => ({
                        product_id: product.id,
                        quantity,
                    })),
                },
            });

            setCart({});
            setReceipt(payload.data);
            notify('success', `Transaksi #${payload.data.id} berhasil. Total ${formatCurrency(payload.data.total_amount)}.`);
            await loadProducts({ silent: true });
        } catch (error) {
            notify('error', buildCheckoutErrorMessage(error));
            await loadProducts({ silent: true });
        } finally {
            setIsCheckingOut(false);
        }
    }

    const loadHistory = useCallback(async () => {
        setIsLoadingHistory(true);
        setHistoryError(null);

        try {
            const payload = await apiRequest('/api/v1/transactions');
            setHistory(Array.isArray(payload?.data) ? payload.data : []);
        } catch (error) {
            setHistoryError(error.message);
        } finally {
            setIsLoadingHistory(false);
        }
    }, []);

    function openHistory() {
        setHistoryOpen(true);
        loadHistory();
    }

    const connectionStyles = {
        loading: { dot: 'bg-amber-500/100', label: 'Menghubungkan...' },
        online: { dot: 'bg-emerald-500/100', label: 'Terhubung' },
        offline: { dot: 'bg-rose-500', label: 'Gagal terhubung' },
    };
    const connection = connectionStyles[connectionStatus] ?? connectionStyles.loading;

    return (
        <AppShell user={user} csrfToken={csrfToken} activePage="pos">
            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_420px]">
                <section className="glass-panel min-w-0 p-4 sm:p-6" aria-labelledby="catalog-heading">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 id="catalog-heading" className="text-lg font-bold tracking-tight text-mist">Katalog Barang</h2>
                            <p className="mt-1 text-sm text-mist/45">Pilih barang untuk dimasukkan ke keranjang.</p>
                        </div>

                        <div className="flex w-full items-center gap-2 sm:max-w-xs">
                            <div className="relative flex-1">
                                <SearchIcon />
                                <input
                                    type="search"
                                    value={searchTerm}
                                    onChange={(event) => setSearchTerm(event.target.value)}
                                    autoComplete="off"
                                    placeholder="Cari barang..."
                                    aria-label="Cari barang"
                                    className="glass-input py-2.5 pl-9 pr-3"
                                />
                            </div>
                            <button type="button" onClick={openHistory} className="btn-ghost shrink-0 px-3 py-2.5 text-xs">
                                <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 2" />
                                    <circle cx="12" cy="12" r="9" />
                                </svg>
                                Riwayat
                            </button>
                        </div>
                    </div>

                    <div className="mt-4 space-y-2" role="status" aria-live="polite">
                        <Alert type={alert?.type} message={alert?.message} onDismiss={() => setAlert(null)} />
                    </div>

                    <div className="mt-4 flex items-center justify-between text-sm text-mist/45">
                        <span>
                            {isLoadingProducts
                                ? 'Memuat barang...'
                                : searchTerm
                                  ? `${filteredProducts.length} dari ${products.length} barang`
                                  : `${products.length} barang tersedia`}
                        </span>
                        <span className="hidden items-center gap-1.5 sm:inline-flex">
                            <span className={`size-1.5 rounded-full ${connection.dot}`} />
                            {connection.label}
                        </span>
                    </div>

                    <div className="mt-3">
                        {isLoadingProducts ? <Loader className="py-16" /> : null}

                        {!isLoadingProducts && loadError ? (
                            <div className="rounded-2xl border border-dashed border-rose-400/25 bg-rose-500/5 px-6 py-10 text-center">
                                <p className="text-sm font-semibold text-rose-300">Katalog gagal dimuat</p>
                                <p className="mt-1 text-xs text-rose-300/80">{loadError}</p>
                                <button
                                    type="button"
                                    onClick={() => loadProducts()}
                                    className="mt-4 inline-flex items-center justify-center rounded-full bg-rose-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-rose-600 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-400/25"
                                >
                                    Coba lagi
                                </button>
                            </div>
                        ) : null}

                        {!isLoadingProducts && !loadError ? (
                            filteredProducts.length === 0 ? (
                                <div className="rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-6 py-10 text-center">
                                    <p className="text-sm font-semibold text-mist/80">
                                        {searchTerm ? 'Barang tidak ditemukan' : 'Belum ada barang'}
                                    </p>
                                    <p className="mt-1 text-xs text-mist/40">
                                        {searchTerm ? 'Coba kata kunci lain.' : 'Tambahkan produk melalui dashboard admin.'}
                                    </p>
                                </div>
                            ) : (
                                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                                    {filteredProducts.map((product) => {
                                        const stock = Number(product.stock) || 0;
                                        const isOutOfStock = stock <= 0;

                                        return (
                                            <button
                                                key={product.id}
                                                type="button"
                                                onClick={() => addToCart(product)}
                                                disabled={isOutOfStock}
                                                aria-label={`Tambah ${product.name} ke keranjang`}
                                                className="group flex h-full flex-col justify-between rounded-2xl border border-line/10 bg-white/[0.04] p-4 text-left backdrop-blur-xl transition hover:-translate-y-0.5 hover:border-accent/40 hover:bg-white/10 hover:shadow-[0_22px_45px_-28px_rgba(0,0,0,0.9)] focus:outline-none focus-visible:ring-4 focus-visible:ring-accent/20 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:translate-y-0 disabled:hover:border-line/10 disabled:hover:bg-white/[0.04] disabled:hover:shadow-none"
                                            >
                                                <div className="flex items-start justify-between gap-3">
                                                    <div className="min-w-0">
                                                        <p className="truncate text-sm font-semibold text-mist" title={product.name}>
                                                            {product.name}
                                                        </p>
                                                        <p className="mt-1 text-sm font-bold text-accent">{formatCurrency(product.price)}</p>
                                                    </div>
                                                    <span
                                                        className={`shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ${
                                                            isOutOfStock
                                                                ? 'bg-rose-500/10 text-rose-300 ring-rose-500/25'
                                                                : 'bg-white/[0.04] text-mist/65 ring-line/10'
                                                        }`}
                                                    >
                                                        {isOutOfStock ? 'Habis' : `${stock} stok`}
                                                    </span>
                                                </div>

                                                <div className="mt-4 flex items-center justify-between gap-2">
                                                    <span className="text-[11px] font-medium text-mist/35">
                                                        {isOutOfStock ? 'Stok habis' : 'Klik untuk tambah'}
                                                    </span>
                                                    <span
                                                        className={`flex size-8 items-center justify-center rounded-full text-lg font-semibold ${
                                                            isOutOfStock
                                                                ? 'bg-white/[0.04] text-mist/30'
                                                                : 'bg-white/[0.06] text-mist transition group-hover:bg-accent group-hover:text-ink'
                                                        }`}
                                                    >
                                                        +
                                                    </span>
                                                </div>
                                            </button>
                                        );
                                    })}
                                </div>
                            )
                        ) : null}
                    </div>
                </section>

                <aside className="glass-panel p-4 sm:p-5 lg:sticky lg:top-4" aria-labelledby="cart-heading">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 id="cart-heading" className="text-lg font-bold tracking-tight text-mist">Keranjang</h2>
                            <p className="mt-1 text-sm text-mist/45">{cartItems.length} jenis barang</p>
                        </div>

                        <button
                            type="button"
                            onClick={() => setCart({})}
                            disabled={cartItems.length === 0}
                            className="rounded-full px-3 py-1.5 text-xs font-semibold text-mist/45 transition hover:bg-rose-500/10 hover:text-rose-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/30 disabled:cursor-not-allowed disabled:opacity-30"
                        >
                            Kosongkan
                        </button>
                    </div>

                    {cartItems.length === 0 ? (
                        <div className="mt-4 rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-5 py-10 text-center">
                            <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-white/[0.04] text-mist/40">
                                <CartIcon />
                            </div>
                            <p className="mt-3 text-sm font-semibold text-mist/80">Keranjang masih kosong</p>
                            <p className="mt-1 text-xs leading-relaxed text-mist/40">Klik barang di katalog untuk mulai transaksi.</p>
                        </div>
                    ) : (
                        <div className="mt-4 max-h-[42vh] space-y-2 overflow-y-auto pr-1">
                            {cartItems.map(({ product, quantity, subtotalCents }) => {
                                const stock = Number(product.stock) || 0;

                                return (
                                    <div key={product.id} className="rounded-2xl border border-line/10 bg-white/[0.04] p-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-semibold text-mist" title={product.name}>
                                                    {product.name}
                                                </p>
                                                <p className="mt-0.5 text-xs text-mist/40">
                                                    {formatCurrency(product.price)} / item
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => removeFromCart(product.id)}
                                                aria-label={`Hapus ${product.name} dari keranjang`}
                                                className="rounded-full p-1.5 text-mist/35 transition hover:bg-rose-500/10 hover:text-rose-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/30"
                                            >
                                                <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                                    <path strokeLinecap="round" d="m6 6 12 12M18 6 6 18" />
                                                </svg>
                                            </button>
                                        </div>

                                        <div className="mt-3 flex items-center justify-between gap-3">
                                            <div className="inline-flex items-center rounded-full border border-line/10 bg-white/[0.04]">
                                                <button
                                                    type="button"
                                                    onClick={() => (quantity <= 1 ? removeFromCart(product.id) : updateQuantity(product, quantity - 1))}
                                                    aria-label={`Kurangi jumlah ${product.name}`}
                                                    className="flex size-8 items-center justify-center rounded-full text-lg font-semibold text-mist/55 transition hover:bg-white/10 hover:text-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-line/20"
                                                >
                                                    &minus;
                                                </button>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max={stock}
                                                    value={quantity}
                                                    onChange={(event) => updateQuantity(product, event.target.value)}
                                                    aria-label={`Jumlah ${product.name}`}
                                                    className="w-11 appearance-none border-0 bg-transparent text-center text-sm font-semibold text-mist outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                                />
                                                <button
                                                    type="button"
                                                    onClick={() => updateQuantity(product, quantity + 1)}
                                                    disabled={quantity >= stock}
                                                    aria-label={`Tambah jumlah ${product.name}`}
                                                    className="flex size-8 items-center justify-center rounded-full text-lg font-semibold text-mist/55 transition hover:bg-white/10 hover:text-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-line/20 disabled:cursor-not-allowed disabled:opacity-30"
                                                >
                                                    +
                                                </button>
                                            </div>
                                            <p className="text-sm font-bold text-mist">{formatCurrency(subtotalCents / 100)}</p>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    <div className="mt-5 border-t border-dashed border-line/15 pt-4">
                        <dl className="space-y-2 text-sm">
                            <div className="flex items-center justify-between text-mist/45">
                                <dt>Jumlah item</dt>
                                <dd>{totalQuantity}</dd>
                            </div>
                            <div className="flex items-end justify-between gap-3">
                                <dt className="text-base font-semibold text-mist/80">Total</dt>
                                <dd className="text-2xl font-bold tracking-tight text-accent">{formatCurrency(totalCents / 100)}</dd>
                            </div>
                        </dl>

                        <button
                            type="button"
                            onClick={handleCheckout}
                            disabled={cartItems.length === 0 || isCheckingOut}
                            aria-busy={isCheckingOut}
                            className="btn-accent mt-4 w-full py-3.5"
                        >
                            <svg className="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 7h18M5 7V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v2M5 7v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7" />
                                <path strokeLinecap="round" strokeLinejoin="round" d="M9 12h6" />
                            </svg>
                            {isCheckingOut ? 'Memproses...' : 'Bayar Sekarang'}
                        </button>

                        <p className="mt-3 text-center text-[11px] leading-relaxed text-mist/30">
                            Transaksi diproses all-or-nothing. Jika satu stok tidak cukup, seluruh perubahan dibatalkan.
                        </p>
                    </div>
                </aside>
            </div>

            <Modal
                open={Boolean(receipt)}
                onClose={() => setReceipt(null)}
                title="Pembayaran Berhasil"
                description="Stok sudah diperbarui secara atomik."
                maxWidth="max-w-md"
            >
                {receipt ? (
                    <>
                        <div className="glass-card p-4 text-sm">
                            <ul className="space-y-2">
                                {(receipt.items ?? []).map((item) => (
                                    <li key={item.id} className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-mist/85">
                                                {item.product?.name ?? `Produk #${item.product_id}`}
                                            </p>
                                            <p className="text-xs text-mist/40">
                                                {item.quantity} &times; {formatCurrency(item.product?.price ?? 0)}
                                            </p>
                                        </div>
                                        <span className="shrink-0 text-sm font-semibold text-mist">{formatCurrency(item.subtotal)}</span>
                                    </li>
                                ))}
                            </ul>

                            <div className="mt-4 space-y-1 border-t border-dashed border-line/15 pt-3 text-xs text-mist/40">
                                <p>Nomor transaksi: #{receipt.id}</p>
                                <p>Waktu: {formatDateTime(receipt.created_at)}</p>
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t border-line/10 pt-3">
                                <span className="text-sm font-semibold text-mist/70">Total dibayar</span>
                                <span className="text-lg font-bold text-accent">{formatCurrency(receipt.total_amount)}</span>
                            </div>
                        </div>

                        <button type="button" onClick={() => setReceipt(null)} className="btn-ghost mt-5 w-full">
                            Transaksi Baru
                        </button>
                    </>
                ) : null}
            </Modal>

            <Modal
                open={historyOpen}
                onClose={() => setHistoryOpen(false)}
                title="Riwayat Transaksi"
                description="Transaksi terbaru beserta status all-or-nothing."
                maxWidth="max-w-2xl"
            >
                {isLoadingHistory ? (
                    <div className="rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-6 py-10">
                        <Loader label="Memuat riwayat transaksi..." />
                    </div>
                ) : null}

                {!isLoadingHistory && historyError ? (
                    <div className="rounded-2xl border border-dashed border-rose-400/25 bg-rose-500/5 px-6 py-10 text-center">
                        <p className="text-sm font-semibold text-rose-300">Gagal memuat riwayat</p>
                        <p className="mt-1 text-xs text-rose-300/80">{historyError}</p>
                    </div>
                ) : null}

                {!isLoadingHistory && !historyError ? (
                    history.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-6 py-10 text-center">
                            <p className="text-sm font-semibold text-mist/80">Belum ada transaksi</p>
                            <p className="mt-1 text-xs text-mist/40">Transaksi yang berhasil akan muncul di sini.</p>
                        </div>
                    ) : (
                        <ul className="space-y-2">
                            {history.map((transaction) => (
                                <li key={transaction.id}>
                                    <details className="group rounded-2xl border border-line/10 bg-white/[0.04] p-4 open:bg-white/[0.07]">
                                        <summary className="flex cursor-pointer list-none items-center justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="text-sm font-semibold text-mist">Transaksi #{transaction.id}</p>
                                                <p className="mt-0.5 text-xs text-mist/40">
                                                    {formatDateTime(transaction.created_at)} &middot; {(transaction.items ?? []).length} jenis barang
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2">
                                                <div className="flex flex-col items-end gap-1">
                                                    <StatusBadge status={transaction.status} />
                                                    <span className="text-sm font-bold text-mist">{formatCurrency(transaction.total_amount)}</span>
                                                </div>
                                                <svg className="size-4 text-mist/30 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="m6 9 6 6 6-6" />
                                                </svg>
                                            </div>
                                        </summary>

                                        {(transaction.items ?? []).length > 0 ? (
                                            <ul className="mt-3 space-y-2 border-t border-dashed border-line/15 pt-3">
                                                {transaction.items.map((item) => (
                                                    <li key={item.id} className="flex items-center justify-between gap-3 text-xs">
                                                        <span className="min-w-0 truncate text-mist/55">
                                                            {item.product?.name ?? `Produk #${item.product_id}`} &times; {item.quantity}
                                                        </span>
                                                        <span className="shrink-0 font-semibold text-mist/80">{formatCurrency(item.subtotal)}</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        ) : (
                                            <p className="mt-3 border-t border-dashed border-line/15 pt-3 text-xs text-rose-300/80">
                                                Tidak ada item tersimpan. Seluruh perubahan stok dibatalkan.
                                            </p>
                                        )}
                                    </details>
                                </li>
                            ))}
                        </ul>
                    )
                ) : null}
            </Modal>
        </AppShell>
    );
}
