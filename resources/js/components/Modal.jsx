import { useEffect } from 'react';

export default function Modal({ open, onClose, title, description, children, maxWidth = 'max-w-md' }) {
    useEffect(() => {
        if (!open) {
            return undefined;
        }

        function handleKeyDown(event) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        document.addEventListener('keydown', handleKeyDown);
        document.body.classList.add('overflow-hidden');

        return () => {
            document.removeEventListener('keydown', handleKeyDown);
            document.body.classList.remove('overflow-hidden');
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-md"
            role="dialog"
            aria-modal="true"
            aria-label={title}
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                className={`w-full ${maxWidth} max-h-[90vh] overflow-y-auto rounded-3xl border border-white/10 bg-white/[0.04] p-5 text-mist shadow-[0_40px_90px_-40px_rgba(0,0,0,0.9)] backdrop-blur-2xl sm:p-6`}
            >
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h2 className="text-lg font-bold tracking-tight text-mist">{title}</h2>
                        {description ? <p className="mt-1 text-xs leading-relaxed text-mist/45">{description}</p> : null}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Tutup dialog"
                        className="icon-button"
                    >
                        <svg className="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                            <path strokeLinecap="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div className="mt-4">{children}</div>
            </div>
        </div>
    );
}
