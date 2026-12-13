import { HardDrive, RotateCcw } from 'lucide-react';

interface DraftRestoredBannerProps {
    visible: boolean;
    onDiscard: () => void;
}

export default function DraftRestoredBanner({
    visible,
    onDiscard,
}: DraftRestoredBannerProps) {
    if (!visible) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2.5 rounded-[12px] border border-sky-200 bg-sky-50 px-4 py-3 text-[12px] text-sky-900 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-start gap-2.5 sm:items-center">
                <HardDrive className="mt-0.5 h-4 w-4 shrink-0 text-sky-600 sm:mt-0" />
                <span>
                    Draft pengisian &amp; berkas yang belum dikirim dipulihkan otomatis dari cache browser Anda.
                </span>
            </div>
            <button
                type="button"
                onClick={onDiscard}
                className="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-[8px] border border-sky-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-sky-800 transition hover:bg-sky-100"
            >
                <RotateCcw className="h-3.5 w-3.5" />
                <span>Hapus Draft</span>
            </button>
        </div>
    );
}
