import { CheckCircle2, Clock, FileCheck2 } from 'lucide-react';
import type { DosenEvaluationStageStatus } from '@/types';

const STATUS_MAP = {
    pending: {
        label: 'Belum Diisi',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
        Icon: Clock,
    },
    awaiting_revision: {
        label: 'Menunggu Verifikasi Revisi',
        className: 'border-indigo-200 bg-indigo-50 text-indigo-700',
        Icon: FileCheck2,
    },
    completed: {
        label: 'Selesai',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        Icon: CheckCircle2,
    },
} as const;

export default function AssignmentStatusBadge({
    status,
}: {
    status: DosenEvaluationStageStatus;
}) {
    const config = STATUS_MAP[status];
    const Icon = config.Icon;

    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap ${config.className}`}
        >
            <Icon className="h-3.5 w-3.5 shrink-0" />
            <span>{config.label}</span>
        </span>
    );
}
