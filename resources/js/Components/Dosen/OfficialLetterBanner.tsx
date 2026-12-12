import { Download, Eye, FileBadge } from 'lucide-react';
import type { DosenOfficialLetterRef } from '@/types';

interface OfficialLetterBannerProps {
    letter?: DosenOfficialLetterRef | null;
    titleLabel: string;
}

export default function OfficialLetterBanner({ letter, titleLabel }: OfficialLetterBannerProps) {
    if (!letter) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 rounded-[16px] border border-emerald-200 bg-emerald-50/80 px-5 py-4 text-[12px] text-emerald-950 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-start gap-3">
                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                    <FileBadge className="h-5 w-5" />
                </div>
                <div>
                    <p className="font-display text-[14px] font-bold text-emerald-950">
                        {titleLabel} Tersedia
                    </p>
                    <p className="mt-0.5 text-emerald-900">
                        Nomor: <span className="font-bold">{letter.letterNumber}</span> · {letter.periodLabel} (Diterbitkan {letter.publishedAt})
                    </p>
                </div>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <a
                    href={letter.viewUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-3.5 py-2 text-[12px] font-semibold text-emerald-800 transition hover:bg-emerald-50"
                >
                    <Eye className="h-4 w-4" />
                    <span>Lihat Surat</span>
                </a>
                <a
                    href={letter.downloadUrl}
                    className="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700"
                >
                    <Download className="h-4 w-4" />
                    <span>Unduh PDF</span>
                </a>
            </div>
        </div>
    );
}
