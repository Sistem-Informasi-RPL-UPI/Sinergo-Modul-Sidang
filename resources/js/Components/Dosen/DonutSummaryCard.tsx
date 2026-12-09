import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import type { DosenDonutSegment } from '@/types';

interface DonutSummaryCardProps {
    title: string;
    subtitle: string;
    headerAction?: ReactNode;
    total: number;
    unitLabel: string;
    segments: DosenDonutSegment[];
    footerInfo?: ReactNode;
    ctaLabel?: string;
    ctaHref?: string;
    footerContent?: ReactNode;
}

export default function DonutSummaryCard({
    title,
    subtitle,
    headerAction,
    total,
    unitLabel,
    segments,
    footerInfo,
    ctaLabel,
    ctaHref,
    footerContent,
}: DonutSummaryCardProps) {
    const radius = 46;
    const circumference = 2 * Math.PI * radius;
    const safeTotal = Math.max(1, total);

    let accumulatedLength = 0;
    const arcs = segments.map((segment) => {
        const proportion = total > 0 ? segment.count / safeTotal : 0;
        const segmentLength = proportion * circumference;
        const dashOffset = -accumulatedLength;
        accumulatedLength += segmentLength;

        return {
            ...segment,
            percent: total > 0 ? Math.round((segment.count / total) * 100) : 0,
            segmentLength,
            dashOffset,
        };
    });

    return (
        <div className="flex min-w-0 flex-col justify-between rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6">
            <div>
                <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3.5">
                    <div className="min-w-0">
                        <h3 className="font-display text-[16px] font-bold text-brand-navy">
                            {title}
                        </h3>
                        <p className="mt-0.5 text-[12px] text-[#71809b]">{subtitle}</p>
                    </div>
                    {headerAction && <div className="shrink-0">{headerAction}</div>}
                </div>

                <div className="mt-4 flex flex-col items-center gap-4 sm:flex-row sm:items-center">
                    {/* Donut SVG Native */}
                    <div className="relative flex h-[124px] w-[124px] shrink-0 items-center justify-center">
                        <svg
                            viewBox="0 0 124 124"
                            className="h-full w-full -rotate-90"
                            role="img"
                            aria-label={`${title}: ${total} ${unitLabel}`}
                        >
                            <circle
                                cx="62"
                                cy="62"
                                r={radius}
                                fill="transparent"
                                stroke="#eef2fc"
                                strokeWidth="15"
                            />
                            {total > 0 &&
                                arcs.map((arc) =>
                                    arc.segmentLength > 0 ? (
                                        <circle
                                            key={arc.label}
                                            cx="62"
                                            cy="62"
                                            r={radius}
                                            fill="transparent"
                                            stroke={arc.color}
                                            strokeWidth="15"
                                            strokeDasharray={`${arc.segmentLength} ${circumference}`}
                                            strokeDashoffset={arc.dashOffset}
                                            strokeLinecap="butt"
                                        />
                                    ) : null,
                                )}
                        </svg>

                        <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span className="font-display text-[24px] font-bold leading-none text-brand-navy">
                                {total}
                            </span>
                            <span className="mt-1 text-[9px] font-semibold uppercase tracking-[0.06em] text-[#71809b]">
                                {unitLabel}
                            </span>
                        </div>
                    </div>

                    {/* Legenda Status */}
                    <div className="w-full min-w-0 flex-1 space-y-2">
                        {arcs.map((arc) => (
                            <div
                                key={arc.label}
                                className="flex items-center justify-between gap-2 rounded-xl border border-[#edf2fb] bg-[#f9fbff] px-3 py-2"
                            >
                                <div className="flex items-center gap-2.5 min-w-0">
                                    <span
                                        className="h-2.5 w-2.5 shrink-0 rounded-full"
                                        style={{ backgroundColor: arc.color }}
                                        aria-hidden="true"
                                    />
                                    <span className="truncate text-[12px] font-semibold text-[#233454]">
                                        {arc.label}
                                    </span>
                                </div>
                                <div className="shrink-0 text-right">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        {arc.count}
                                    </span>
                                    <span className="ml-1.5 text-[11px] text-[#71809b]">
                                        ({arc.percent}%)
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            {footerContent ? (
                <div className="mt-5 border-t border-[#edf1fa] pt-3.5">{footerContent}</div>
            ) : (
                <div className="mt-5 flex flex-col gap-2.5 border-t border-[#edf1fa] pt-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="text-[11px] font-medium text-[#5c6a84]">
                        {footerInfo}
                    </div>
                    {ctaHref && ctaLabel && (
                        <Link
                            href={ctaHref}
                            className="inline-flex min-h-[36px] w-fit shrink-0 items-center gap-1.5 rounded-[10px] bg-brand-navy px-3.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-brand-primary"
                        >
                            <span>{ctaLabel}</span>
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    )}
                </div>
            )}
        </div>
    );
}
