import { useCallback, useEffect, useRef, useState } from 'react';

import Alert from '../components/Alert';
import AppShell from '../components/AppShell';
import Loader from '../components/Loader';
import Modal from '../components/Modal';
import StatusBadge from '../components/StatusBadge';
import { apiRequest } from '../lib/api';
import { formatCurrency, formatDateTime } from '../lib/format';

const ALERT_AUTO_DISMISS_MS = 6000;

const LABEL_CLASS = 'block text-sm font-semibold text-mist/70';
const INPUT_CLASS_NORMAL = 'glass-input mt-1.5';
const INPUT_CLASS_ERROR = 'glass-input glass-input-error mt-1.5';
const PRIMARY_BUTTON_CLASS = 'btn-accent';
const SECONDARY_BUTTON_CLASS = 'btn-ghost';

function FieldError({ message }) {
    if (!message) {
        return null;
    }

    return <p className="mt-1 text-xs font-medium text-rose-300">{message}</p>;
}

function RevenueIcon() {
    return (
        <svg className="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 3v18m4-14.5c0-1.4-1.8-2.5-4-2.5s-4 1.1-4 2.5S9.8 9 12 9s4 1.1 4 2.5S14.2 14 12 14s-4 1.1-4 2.5S9.8 19 12 19s4-1.1 4-2.5" />
        </svg>
    );
}

function ReceiptIcon() {
    return (
        <svg className="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z" />
            <path strokeLinecap="round" d="M9 8h6M9 12h6" />
        </svg>
    );
}

function WarningIcon() {
    return (
        <svg className="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v5m0 3.5v.5M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
        </svg>
    );
}

function StatCard({ label, value, hint, tone }) {
    const tones = {
        accent: 'bg-accent/10 text-accent ring-accent/20',
        steel: 'bg-white/[0.04] text-mist/70 ring-line/10',
        amber: 'bg-amber-500/100/10 text-amber-300 ring-amber-500/25',
    };
    const icons = {
        accent: RevenueIcon,
        steel: ReceiptIcon,
        amber: WarningIcon,
    };
    const Icon = icons[tone] ?? ReceiptIcon;

    return (
        <div className="glass-panel p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-xs font-semibold uppercase tracking-[0.16em] text-mist/45">{label}</p>
                    <p className="mt-2 truncate text-2xl font-bold tracking-tight text-mist">{value}</p>
                    <p className="mt-1 text-xs text-mist/35">{hint}</p>
                </div>
                <span className={`flex size-10 shrink-0 items-center justify-center rounded-2xl ring-1 ${tones[tone] ?? tones.steel}`}>
                    <Icon />
                </span>
            </div>
        </div>
    );
}

function ProductFormModal({ product, csrfToken, onClose, onSaved }) {
    const isEdit = Boolean(product);
    const [form, setForm] = useState({
        name: product?.name ?? '',
        price: product ? String(Number(product.price)) : '',
        stock: product ? String(product.stock) : '',
    });
    const [errors, setErrors] = useState({});
    const [formError, setFormError] = useState(null);
    const [isSaving, setIsSaving] = useState(false);

    function updateField(field, value) {
        setForm((current) => ({ ...current, [field]: value }));
    }

    async function handleSubmit(event) {
        event.preventDefault();

        const nextErrors = {};
        const trimmedName = form.name.trim();
        const price = Number(form.price);
        const stock = Number(form.stock);

        if (!trimmedName) {
            nextErrors.name = 'Nama produk wajib diisi.';
        }

        if (!Number.isFinite(price) || price <= 0) {
            nextErrors.price = 'Harga harus lebih dari 0.';
        }

        if (!isEdit && (!Number.isInteger(stock) || stock < 0)) {
            nextErrors.stock = 'Stok harus berupa bilangan bulat dan tidak boleh negatif.';
        }

        if (Object.keys(nextErrors).length > 0) {
            setErrors(nextErrors);

            return;
        }

        setErrors({});
        setFormError(null);
        setIsSaving(true);

        try {
            const body = { name: trimmedName, price };

            if (!isEdit) {
                body.stock = stock;
            }

            await apiRequest(isEdit ? `/admin/api/products/${product.id}` : '/admin/api/products', {
                method: isEdit ? 'PUT' : 'POST',
                body,
                csrfToken,
            });

            onSaved(isEdit ? 'Produk berhasil diperbarui.' : 'Produk baru berhasil ditambahkan.');
        } catch (error) {
            const serverErrors = error.payload?.errors ?? {};

            setErrors(
                Object.fromEntries(
                    Object.entries(serverErrors).map(([field, messages]) => [
                        field,
                        Array.isArray(messages) ? messages[0] : messages,
                    ]),
                ),
            );
            setFormError(error.message);
        } finally {
            setIsSaving(false);
        }
    }

    return (
        <Modal
            open
            onClose={onClose}
            title={isEdit ? 'Edit Produk' : 'Tambah Produk Baru'}
            description={isEdit ? 'Perbarui nama dan harga jual barang.' : 'Masukkan detail barang yang akan dijual di kasir.'}
        >
            <form onSubmit={handleSubmit} className="space-y-4">
                {formError ? <Alert type="error" message={formError} /> : null}

                <div>
                    <label htmlFor="product-name" className={LABEL_CLASS}>Nama produk</label>
                    <input
                        id="product-name"
                        type="text"
                        value={form.name}
                        onChange={(event) => updateField('name', event.target.value)}
                        maxLength={255}
                        placeholder="Contoh: Air Mineral 600 ml"
                        className={errors.name ? INPUT_CLASS_ERROR : INPUT_CLASS_NORMAL}
                    />
                    <FieldError message={errors.name} />
                </div>

                <div>
                    <label htmlFor="product-price" className={LABEL_CLASS}>Harga jual (Rp)</label>
                    <input
                        id="product-price"
                        type="number"
                        min="0.01"
                        step="0.01"
                        value={form.price}
                        onChange={(event) => updateField('price', event.target.value)}
                        placeholder="4000"
                        className={errors.price ? INPUT_CLASS_ERROR : INPUT_CLASS_NORMAL}
                    />
                    <FieldError message={errors.price} />
                </div>

                {!isEdit ? (
                    <div>
                        <label htmlFor="product-stock" className={LABEL_CLASS}>Stok awal</label>
                        <input
                            id="product-stock"
                            type="number"
                            min="0"
                            step="1"
                            value={form.stock}
                            onChange={(event) => updateField('stock', event.target.value)}
                            placeholder="0"
                            className={errors.stock ? INPUT_CLASS_ERROR : INPUT_CLASS_NORMAL}
                        />
                        <FieldError message={errors.stock} />
                        <p className="mt-1 text-xs text-mist/35">Stok tidak boleh negatif. Gunakan tombol restock untuk menambah stok.</p>
                    </div>
                ) : null}

                <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" onClick={onClose} className={SECONDARY_BUTTON_CLASS}>
                        Batal
                    </button>
                    <button type="submit" disabled={isSaving} className={PRIMARY_BUTTON_CLASS}>
                        {isSaving ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Tambah Produk'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

function RestockModal({ product, csrfToken, onClose, onSaved }) {
    const [quantity, setQuantity] = useState('10');
    const [error, setError] = useState(null);
    const [formError, setFormError] = useState(null);
    const [isSaving, setIsSaving] = useState(false);

    async function handleSubmit(event) {
        event.preventDefault();

        const numericQuantity = Number(quantity);

        if (!Number.isInteger(numericQuantity) || numericQuantity < 1) {
            setError('Jumlah restock minimal 1 dan harus bilangan bulat.');

            return;
        }

        setError(null);
        setFormError(null);
        setIsSaving(true);

        try {
            await apiRequest(`/admin/api/products/${product.id}/restock`, {
                method: 'POST',
                body: { quantity: numericQuantity },
                csrfToken,
            });

            onSaved(`Stok ${product.name} bertambah ${numericQuantity}.`);
        } catch (requestError) {
            setError(requestError.payload?.errors?.quantity?.[0] ?? null);
            setFormError(requestError.message);
        } finally {
            setIsSaving(false);
        }
    }

    return (
        <Modal
            open
            onClose={onClose}
            title="Tambah Stok"
            description={`${product.name} · stok saat ini ${product.stock}`}
        >
            <form onSubmit={handleSubmit} className="space-y-4">
                {formError ? <Alert type="error" message={formError} /> : null}

                <div>
                    <label htmlFor="restock-quantity" className={LABEL_CLASS}>Jumlah tambahan</label>
                    <input
                        id="restock-quantity"
                        type="number"
                        min="1"
                        step="1"
                        value={quantity}
                        onChange={(event) => setQuantity(event.target.value)}
                        className={error ? INPUT_CLASS_ERROR : INPUT_CLASS_NORMAL}
                    />
                    <FieldError message={error} />
                </div>

                <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" onClick={onClose} className={SECONDARY_BUTTON_CLASS}>
                        Batal
                    </button>
                    <button type="submit" disabled={isSaving} className={PRIMARY_BUTTON_CLASS}>
                        {isSaving ? 'Memproses...' : 'Tambah Stok'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

function DeleteProductModal({ product, csrfToken, onClose, onSaved }) {
    const [error, setError] = useState(null);
    const [isDeleting, setIsDeleting] = useState(false);

    async function handleDelete() {
        setError(null);
        setIsDeleting(true);

        try {
            await apiRequest(`/admin/api/products/${product.id}`, {
                method: 'DELETE',
                csrfToken,
            });

            onSaved(`Produk ${product.name} berhasil dihapus.`);
        } catch (requestError) {
            setError(requestError.message);
        } finally {
            setIsDeleting(false);
        }
    }

    return (
        <Modal open onClose={onClose} title="Hapus Produk" description="Tindakan ini tidak dapat dibatalkan.">
            <div className="space-y-4">
                {error ? <Alert type="error" message={error} /> : null}

                <p className="text-sm leading-relaxed text-mist/55">
                    Yakin ingin menghapus <span className="font-semibold text-mist">{product.name}</span>? Produk yang sudah
                    pernah dipakai dalam transaksi tidak dapat dihapus untuk menjaga integritas riwayat.
                </p>

                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" onClick={onClose} className={SECONDARY_BUTTON_CLASS}>
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={handleDelete}
                        disabled={isDeleting}
                        className="inline-flex items-center justify-center gap-2 rounded-2xl bg-rose-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-400/25 disabled:cursor-not-allowed disabled:bg-white/[0.06] disabled:text-mist/40 disabled:shadow-none"
                    >
                        {isDeleting ? 'Menghapus...' : 'Hapus Produk'}
                    </button>
                </div>
            </div>
        </Modal>
    );
}

function TransactionLog({ transactions }) {
    if (transactions.length === 0) {
        return (
            <div className="rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-6 py-10 text-center">
                <p className="text-sm font-semibold text-mist/80">Belum ada transaksi</p>
                <p className="mt-1 text-xs text-mist/40">Transaksi dari halaman kasir akan tampil di sini.</p>
            </div>
        );
    }

    return (
        <ul className="space-y-2">
            {transactions.map((transaction) => (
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
    );
}

export default function AdminDashboard({ user, csrfToken, statusMessage = '' }) {
    const [dashboard, setDashboard] = useState(null);
    const [isLoading, setIsLoading] = useState(true);
    const [loadError, setLoadError] = useState(null);
    const [alert, setAlert] = useState(() =>
        statusMessage ? { id: 0, type: 'info', message: statusMessage } : null,
    );
    const [modal, setModal] = useState(null);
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

    const loadDashboard = useCallback(async ({ silent = false } = {}) => {
        if (!silent) {
            setIsLoading(true);
            setLoadError(null);
        }

        try {
            const payload = await apiRequest('/admin/api/dashboard');

            setDashboard({
                stats: payload?.stats ?? {},
                products: Array.isArray(payload?.products) ? payload.products : [],
                transactions: Array.isArray(payload?.transactions) ? payload.transactions : [],
            });
        } catch (error) {
            setLoadError(error.message);
        } finally {
            if (!silent) {
                setIsLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        loadDashboard();
    }, [loadDashboard]);

    function handleSaved(message) {
        setModal(null);
        notify('success', message);
        loadDashboard({ silent: true });
    }

    const stats = dashboard?.stats ?? {};
    const products = dashboard?.products ?? [];
    const transactions = dashboard?.transactions ?? [];

    return (
        <AppShell user={user} csrfToken={csrfToken} activePage="admin">
            <div className="space-y-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-lg font-bold tracking-tight text-mist">Ringkasan Operasional</h2>
                        <p className="mt-1 text-sm text-mist/45">Pantau pendapatan, stok, dan hasil transaksi koperasi.</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <button type="button" onClick={() => loadDashboard()} className={SECONDARY_BUTTON_CLASS}>
                            <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7" />
                            </svg>
                            Segarkan
                        </button>
                        <button type="button" onClick={() => setModal({ type: 'create' })} className={PRIMARY_BUTTON_CLASS}>
                            <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                <path strokeLinecap="round" d="M12 5v14M5 12h14" />
                            </svg>
                            Tambah Produk
                        </button>
                    </div>
                </div>

                <div className="space-y-2" role="status" aria-live="polite">
                    <Alert type={alert?.type} message={alert?.message} onDismiss={() => setAlert(null)} />
                </div>

                {loadError ? <Alert type="error" message={`Gagal memuat dashboard: ${loadError}`} /> : null}

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <StatCard
                        label="Total Pendapatan"
                        value={isLoading ? '...' : formatCurrency(stats.total_revenue ?? 0)}
                        hint="Hanya dari transaksi SUCCESS"
                        tone="accent"
                    />
                    <StatCard
                        label="Transaksi Berhasil"
                        value={isLoading ? '...' : String(stats.successful_transactions ?? 0)}
                        hint="Transaksi dengan status SUCCESS"
                        tone="steel"
                    />
                    <StatCard
                        label="Stok Menipis"
                        value={isLoading ? '...' : String(stats.low_stock_products ?? 0)}
                        hint="Produk dengan stok kurang dari 10"
                        tone="amber"
                    />
                </div>

                <section className="glass-panel p-4 sm:p-6" aria-labelledby="products-heading">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 id="products-heading" className="text-base font-bold tracking-tight text-mist">Manajemen Produk</h3>
                            <p className="mt-1 text-sm text-mist/45">{products.length} barang terdaftar di katalog kasir.</p>
                        </div>
                        <span className="inline-flex items-center gap-1.5 self-start rounded-full border border-amber-500/25 bg-amber-500/100/10 px-3 py-1.5 text-xs font-semibold text-amber-300">
                            <span className="size-1.5 rounded-full bg-amber-500/100" />
                            {stats.low_stock_products ?? 0} stok menipis
                        </span>
                    </div>

                    <div className="mt-4 overflow-x-auto">
                        <table className="min-w-full divide-y divide-line/10 text-left text-sm">
                            <thead>
                                <tr className="text-xs uppercase tracking-wider text-mist/40">
                                    <th scope="col" className="px-3 py-3 font-semibold">Barang</th>
                                    <th scope="col" className="px-3 py-3 font-semibold">Harga</th>
                                    <th scope="col" className="px-3 py-3 font-semibold">Stok</th>
                                    <th scope="col" className="px-3 py-3 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line/10">
                                {isLoading ? (
                                    <tr>
                                        <td colSpan="4" className="px-3 py-10">
                                            <Loader label="Memuat produk..." />
                                        </td>
                                    </tr>
                                ) : products.length === 0 ? (
                                    <tr>
                                        <td colSpan="4" className="px-3 py-10 text-center text-sm text-mist/45">Belum ada produk. Tambahkan produk pertama Anda.</td>
                                    </tr>
                                ) : (
                                    products.map((product) => {
                                        const stock = Number(product.stock) || 0;
                                        const isLowStock = stock < 10;

                                        return (
                                            <tr key={product.id} className="transition hover:bg-white/[0.06]">
                                                <td className="max-w-[18rem] px-3 py-3">
                                                    <p className="truncate font-semibold text-mist" title={product.name}>{product.name}</p>
                                                    <p className="text-xs text-mist/30">ID #{product.id}</p>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3 font-medium text-mist/60">{formatCurrency(product.price)}</td>
                                                <td className="whitespace-nowrap px-3 py-3">
                                                    <span
                                                        className={`inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ${
                                                            stock === 0
                                                                ? 'bg-rose-500/10 text-rose-300 ring-rose-500/25'
                                                                : isLowStock
                                                                  ? 'bg-amber-500/100/10 text-amber-300 ring-amber-500/25'
                                                                  : 'bg-emerald-500/100/10 text-emerald-300 ring-emerald-500/25'
                                                        }`}
                                                    >
                                                        {stock} unit
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-3">
                                                    <div className="flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            onClick={() => setModal({ type: 'restock', product })}
                                                            className="inline-flex items-center gap-1 rounded-full border border-accent/20 bg-accent/10 px-2.5 py-1.5 text-[11px] font-semibold text-accent transition hover:bg-accent/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/30"
                                                        >
                                                            <svg className="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" aria-hidden="true">
                                                                <path strokeLinecap="round" d="M12 5v14M5 12h14" />
                                                            </svg>
                                                            Restock
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setModal({ type: 'edit', product })}
                                                            aria-label={`Edit ${product.name}`}
                                                            className="icon-button hover:text-accent"
                                                        >
                                                            <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Z" />
                                                                <path strokeLinecap="round" d="m13.5 6.5 3 3" />
                                                            </svg>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => setModal({ type: 'delete', product })}
                                                            aria-label={`Hapus ${product.name}`}
                                                            className="icon-button hover:text-rose-300"
                                                        >
                                                            <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M4 7h16M9 7V5h6v2m-8 0 1 13h8l1-13" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="glass-panel p-4 sm:p-6" aria-labelledby="transactions-heading">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 id="transactions-heading" className="text-base font-bold tracking-tight text-mist">Log Riwayat Transaksi</h3>
                            <p className="mt-1 text-sm text-mist/45">20 transaksi terbaru beserta hasil all-or-nothing.</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                            <span className="rounded-full border border-emerald-500/25 bg-emerald-500/100/10 px-2.5 py-1 text-emerald-300">SUCCESS</span>
                            <span className="rounded-full border border-rose-500/25 bg-rose-500/10 px-2.5 py-1 text-rose-300">ROLLED_BACK</span>
                            <span className="rounded-full border border-amber-500/25 bg-amber-500/100/10 px-2.5 py-1 text-amber-300">FAILED</span>
                        </div>
                    </div>

                    <div className="mt-4">
                        {isLoading ? (
                            <div className="rounded-2xl border border-dashed border-line/15 bg-white/[0.03] px-6 py-10">
                                <Loader label="Memuat riwayat transaksi..." />
                            </div>
                        ) : (
                            <TransactionLog transactions={transactions} />
                        )}
                    </div>
                </section>
            </div>

            {modal?.type === 'create' ? (
                <ProductFormModal key="create" csrfToken={csrfToken} onClose={() => setModal(null)} onSaved={handleSaved} />
            ) : null}

            {modal?.type === 'edit' ? (
                <ProductFormModal
                    key={`edit-${modal.product.id}`}
                    product={modal.product}
                    csrfToken={csrfToken}
                    onClose={() => setModal(null)}
                    onSaved={handleSaved}
                />
            ) : null}

            {modal?.type === 'restock' ? (
                <RestockModal
                    key={`restock-${modal.product.id}`}
                    product={modal.product}
                    csrfToken={csrfToken}
                    onClose={() => setModal(null)}
                    onSaved={handleSaved}
                />
            ) : null}

            {modal?.type === 'delete' ? (
                <DeleteProductModal
                    key={`delete-${modal.product.id}`}
                    product={modal.product}
                    csrfToken={csrfToken}
                    onClose={() => setModal(null)}
                    onSaved={handleSaved}
                />
            ) : null}
        </AppShell>
    );
}
