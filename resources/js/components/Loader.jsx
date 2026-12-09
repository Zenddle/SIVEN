// From Uiverse.io by Li-Deheng - https://uiverse.io/Li-Deheng/bright-firefox-37
// MIT License, Copyright (c) Li-Deheng (李德恒)

export default function Loader({ label, className = '' }) {
    return (
        <div
            className={`flex flex-col items-center justify-center gap-3 ${className}`}
            role="status"
            aria-live="polite"
            aria-label={label ?? 'Memuat'}
        >
            <div className="siven-loader" aria-hidden="true">
                {Array.from({ length: 4 }).map((_, index) => (
                    <div key={index} className="siven-loader-circle">
                        <div className="siven-loader-dot" />
                        <div className="siven-loader-outline" />
                    </div>
                ))}
            </div>
            {label ? <p className="text-xs font-medium text-mist/50">{label}</p> : null}
        </div>
    );
}
