import type { SkeletonVariant } from '@/hooks/useNavigationSkeleton';

interface PageTransitionSkeletonProps {
    variant?: SkeletonVariant;
}

function SkeletonHeader() {
    return (
        <div className="space-y-2.5 border-b border-brand-sky/70 pb-5">
            <div className="h-3.5 w-32 rounded-full bg-[#dce6fb]" />
            <div className="h-8 w-64 max-w-full rounded-xl bg-[#d4e1fa]" />
            <div className="h-4 w-96 max-w-full rounded-lg bg-[#e4ecfc]" />
        </div>
    );
}

export default function PageTransitionSkeleton({ variant = 'table' }: PageTransitionSkeletonProps) {
    return (
        <div
            role="status"
            aria-label="Memuat halaman..."
            className="animate-pulse space-y-6 pt-2"
        >
            {variant === 'beranda' && (
                <>
                    {/* Hero Banner */}
                    <div className="rounded-[24px] border border-brand-sky/70 bg-white p-7 shadow-2xs sm:p-10">
                        <div className="h-3.5 w-40 rounded-full bg-[#dce6fb]" />
                        <div className="mt-3 h-8 w-72 max-w-full rounded-xl bg-[#d4e1fa]" />
                        <div className="mt-2.5 h-4 w-96 max-w-full rounded-lg bg-[#e4ecfc]" />
                        <div className="mt-6 flex flex-wrap gap-3">
                            <div className="h-10 w-40 rounded-xl bg-[#d4e1fa]" />
                            <div className="h-10 w-32 rounded-xl bg-[#e4ecfc]" />
                        </div>
                    </div>

                    {/* Grid Statistik / Tahapan */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {[0, 1, 2, 3].map((idx) => (
                            <div
                                key={idx}
                                className="rounded-[16px] border border-brand-sky/70 bg-white p-5 shadow-2xs"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <div className="h-3.5 w-24 rounded-full bg-[#e4ecfc]" />
                                    <div className="h-9 w-9 rounded-xl bg-[#dce6fb]" />
                                </div>
                                <div className="mt-4 h-7 w-16 rounded-lg bg-[#d4e1fa]" />
                                <div className="mt-2 h-3 w-32 rounded-full bg-[#edf2fc]" />
                            </div>
                        ))}
                    </div>

                    {/* 2 Kolom Grafik / Jadwal */}
                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-2">
                        {[0, 1].map((col) => (
                            <div
                                key={col}
                                className="space-y-4 rounded-[20px] border border-brand-sky/70 bg-white p-6 shadow-2xs"
                            >
                                <div className="h-5 w-44 rounded-lg bg-[#d4e1fa]" />
                                <div className="h-44 w-full rounded-2xl bg-[#eef3fd]" />
                            </div>
                        ))}
                    </div>
                </>
            )}

            {variant === 'form' && (
                <>
                    <SkeletonHeader />

                    {/* Syarat Prasyarat */}
                    <div className="rounded-[12px] border border-brand-sky/70 bg-white p-5">
                        <div className="h-5 w-44 rounded-lg bg-[#d4e1fa]" />
                        <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            {[0, 1, 2].map((idx) => (
                                <div key={idx} className="h-11 rounded-xl bg-[#eef3fd]" />
                            ))}
                        </div>
                    </div>

                    {/* Form Judul & Baris Unggah Berkas */}
                    <div className="space-y-4 rounded-[12px] border border-brand-sky/70 bg-[#f2f7ff]/80 p-6">
                        <div className="h-6 w-52 rounded-lg bg-[#d4e1fa]" />
                        <div className="h-11 w-full rounded-xl bg-white" />
                        {[0, 1, 2].map((row) => (
                            <div
                                key={row}
                                className="flex flex-col gap-3 rounded-[12px] border border-brand-sky/50 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="h-10 w-10 shrink-0 rounded-lg bg-[#dce6fb]" />
                                    <div className="space-y-2">
                                        <div className="h-4 w-56 max-w-full rounded-lg bg-[#d4e1fa]" />
                                        <div className="h-3 w-40 rounded-full bg-[#e4ecfc]" />
                                    </div>
                                </div>
                                <div className="h-9 w-28 shrink-0 rounded-lg bg-[#dce6fb]" />
                            </div>
                        ))}
                    </div>
                </>
            )}

            {variant === 'detail' && (
                <>
                    <SkeletonHeader />

                    {/* Kartu Info & Judul */}
                    <div className="rounded-[20px] border border-brand-sky/70 bg-white p-6 shadow-2xs">
                        <div className="h-5 w-52 rounded-lg bg-[#d4e1fa]" />
                        <div className="mt-3 h-16 w-full rounded-2xl bg-[#eef3fd]" />
                        <div className="mt-4 flex flex-wrap gap-2.5">
                            {[0, 1, 2].map((chip) => (
                                <div key={chip} className="h-9 w-36 rounded-xl bg-[#e4ecfc]" />
                            ))}
                        </div>
                    </div>

                    {/* 2 Kolom Dewan */}
                    <div className="grid grid-cols-1 gap-5 xl:grid-cols-2">
                        {[0, 1].map((col) => (
                            <div
                                key={col}
                                className="space-y-3 rounded-[16px] border border-brand-sky/70 bg-white p-5"
                            >
                                <div className="h-4 w-36 rounded-full bg-[#d4e1fa]" />
                                <div className="h-14 rounded-xl bg-[#eef3fd]" />
                                <div className="h-14 rounded-xl bg-[#eef3fd]" />
                            </div>
                        ))}
                    </div>

                    {/* Rubrik / Catatan */}
                    <div className="h-48 rounded-[20px] border border-brand-sky/70 bg-white p-6 shadow-2xs" />
                </>
            )}

            {variant === 'schedule' && (
                <>
                    <SkeletonHeader />

                    {/* Filter Bar */}
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-[16px] border border-brand-sky/70 bg-white p-4">
                        <div className="flex flex-wrap gap-2">
                            {[0, 1, 2].map((tab) => (
                                <div key={tab} className="h-9 w-28 rounded-full bg-[#e4ecfc]" />
                            ))}
                        </div>
                        <div className="h-9 w-56 rounded-xl bg-[#eef3fd]" />
                    </div>

                    {/* Daftar Kartu Jadwal */}
                    <div className="space-y-4">
                        {[0, 1, 2].map((card) => (
                            <div
                                key={card}
                                className="rounded-[18px] border border-brand-sky/70 bg-white p-5 shadow-2xs"
                            >
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="space-y-2">
                                        <div className="h-4 w-32 rounded-full bg-[#dce6fb]" />
                                        <div className="h-5 w-64 max-w-full rounded-lg bg-[#d4e1fa]" />
                                        <div className="h-3.5 w-48 rounded-full bg-[#e4ecfc]" />
                                    </div>
                                    <div className="h-9 w-36 shrink-0 rounded-xl bg-[#dce6fb]" />
                                </div>
                            </div>
                        ))}
                    </div>
                </>
            )}

            {variant === 'table' && (
                <>
                    <SkeletonHeader />

                    {/* Ringkasan Kartu */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        {[0, 1, 2].map((idx) => (
                            <div
                                key={idx}
                                className="rounded-[16px] border border-brand-sky/70 bg-white p-5 shadow-2xs"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <div className="h-3.5 w-24 rounded-full bg-[#e4ecfc]" />
                                    <div className="h-9 w-9 rounded-xl bg-[#dce6fb]" />
                                </div>
                                <div className="mt-4 h-7 w-16 rounded-lg bg-[#d4e1fa]" />
                                <div className="mt-2 h-3 w-36 rounded-full bg-[#edf2fc]" />
                            </div>
                        ))}
                    </div>

                    {/* Tabel */}
                    <div className="overflow-hidden rounded-[16px] border border-brand-sky/70 bg-white shadow-2xs">
                        <div className="h-11 bg-[#dce6fb]/80 px-6" />
                        <div className="divide-y divide-[#edf2fc] p-5">
                            {[0, 1, 2, 3].map((row) => (
                                <div key={row} className="flex items-center justify-between gap-4 py-3.5">
                                    <div className="space-y-2">
                                        <div className="h-4 w-48 max-w-full rounded-lg bg-[#e4ecfc]" />
                                        <div className="h-3 w-32 rounded-full bg-[#edf2fc]" />
                                    </div>
                                    <div className="h-8 w-24 shrink-0 rounded-lg bg-[#dce6fb]" />
                                </div>
                            ))}
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}
