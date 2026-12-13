import { Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, X } from 'lucide-react';
import type { ReactNode } from 'react';

export interface NextStepModalAction {
    label: string;
    href?: string;
    onClick?: () => void;
}

interface NextStepModalProps {
    open: boolean;
    onClose: () => void;
    badge?: string;
    title: string;
    description: ReactNode;
    primaryAction?: NextStepModalAction;
    secondaryLabel?: string;
}

export default function NextStepModal({
    open,
    onClose,
    badge,
    title,
    description,
    primaryAction,
    secondaryLabel = 'Tutup',
}: NextStepModalProps) {
    if (!open) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
            <div
                role="dialog"
                aria-modal="true"
                className="w-full max-w-[460px] rounded-[22px] border border-[#dce6fb] bg-white p-5 shadow-2xl sm:p-6"
            >
                <div className="flex items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-600">
                            <CheckCircle2 className="h-5 w-5" />
                        </span>
                        <div>
                            {badge && (
                                <span className="inline-block rounded-md border border-[#d8e3fb] bg-[#eef3ff] px-2 py-0.5 text-[10px] font-bold text-brand-primary">
                                    {badge}
                                </span>
                            )}
                            <h3 className="mt-1.5 font-display text-[17px] font-bold text-brand-navy">
                                {title}
                            </h3>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100"
                        aria-label="Tutup modal panduan langkah selanjutnya"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <div className="mt-4 rounded-[14px] border border-[#e3ecfc] bg-[#f7faff] p-3.5 text-[12px] leading-relaxed text-[#4f5d78]">
                    {description}
                </div>

                <div className="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={onClose}
                        className="inline-flex min-h-[40px] items-center justify-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                    >
                        {secondaryLabel}
                    </button>
                    {primaryAction &&
                        (primaryAction.href ? (
                            <Link
                                href={primaryAction.href}
                                onClick={onClose}
                                className="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-navy"
                            >
                                <span>{primaryAction.label}</span>
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        ) : (
                            <button
                                type="button"
                                onClick={() => {
                                    primaryAction.onClick?.();
                                    onClose();
                                }}
                                className="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-navy"
                            >
                                <span>{primaryAction.label}</span>
                                <ArrowRight className="h-4 w-4" />
                            </button>
                        ))}
                </div>
            </div>
        </div>
    );
}
