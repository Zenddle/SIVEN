const STYLES = {
    success: {
        wrapper: 'border-emerald-500/25 bg-emerald-500/100/10 text-emerald-300',
        icon: 'text-emerald-300',
        path: 'm5 12 4 4L19 6',
    },
    error: {
        wrapper: 'border-rose-500/25 bg-rose-500/100/10 text-rose-300',
        icon: 'text-rose-300',
        path: 'M12 8v5m0 3.5v.5M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    },
    warning: {
        wrapper: 'border-amber-500/30 bg-amber-500/100/10 text-amber-300',
        icon: 'text-amber-300',
        path: 'M12 8v5m0 3.5v.5M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    },
    info: {
        wrapper: 'border-white/10 bg-white/[0.04] text-mist/75',
        icon: 'text-accent',
        path: 'M12 11v5m0-8.5v.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    },
};

export default function Alert({ type = 'info', message, onDismiss }) {
    if (!message) {
        return null;
    }

    const style = STYLES[type] ?? STYLES.info;

    return (
        <div className={`flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm shadow-sm shadow-line/5 backdrop-blur-xl ${style.wrapper}`} role={type === 'error' ? 'alert' : 'status'}>
            <svg className={`mt-0.5 size-5 shrink-0 ${style.icon}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                <path strokeLinecap="round" strokeLinejoin="round" d={style.path} />
            </svg>
            <p className="flex-1 leading-relaxed">{message}</p>
            {onDismiss ? (
                <button
                    type="button"
                    onClick={onDismiss}
                    aria-label="Tutup pesan"
                    className="rounded-full p-1 opacity-60 transition hover:bg-line/5 hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/25"
                >
                    <svg className="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                        <path strokeLinecap="round" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            ) : null}
        </div>
    );
}
