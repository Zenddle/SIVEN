const STATUS_STYLES = {
    SUCCESS: 'bg-emerald-500/100/10 text-emerald-300 ring-emerald-400/30',
    FAILED: 'bg-amber-500/100/10 text-amber-300 ring-amber-400/30',
    ROLLED_BACK: 'bg-rose-500/100/10 text-rose-300 ring-rose-400/30',
};

const STATUS_LABELS = {
    SUCCESS: 'SUCCESS',
    FAILED: 'FAILED',
    ROLLED_BACK: 'ROLLED_BACK',
};

export default function StatusBadge({ status }) {
    const style = STATUS_STYLES[status] ?? 'bg-white/[0.04] text-mist/60 ring-line/10';

    return (
        <span className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ${style}`}>
            {STATUS_LABELS[status] ?? status ?? 'UNKNOWN'}
        </span>
    );
}
