export default function PageTransitionSkeleton() {
    return (
        <div
            role="status"
            aria-label="Memuat halaman..."
            className="animate-pulse space-y-6 pt-2"
        >
            {/* Header & deskripsi */}
            <div className="space-y-2.5 border-b border-brand-sky/70 pb-5">
                <div className="h-3.5 w-32 rounded-full bg-[#dce6fb]" />
                <div className="h-8 w-64 max-w-full rounded-xl bg-[#d4e1fa]" />
                <div className="h-4 w-96 max-w-full rounded-lg bg-[#e4ecfc]" />
            </div>

            {/* Ringkasan kartu 3 kolom */}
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

            {/* Panel utama / tabel */}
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
        </div>
    );
}
