import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Clock, Download, Eye, FileBadge } from 'lucide-react';
import { useState } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type { KaprodiSummary, OfficialLetterRecord, SharedPageProps } from '@/types';

interface KaprodiSuratProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    letters: OfficialLetterRecord[];
    statusFilter: string;
    errors?: Record<string, string>;
}

export default function KaprodiSuratIndex({
    kaprodi,
    letters,
    statusFilter,
    flash,
    errors,
}: KaprodiSuratProps) {
    const [activeFilter, setActiveFilter] = useState<'all' | 'awaiting_kaprodi' | 'published'>(
        statusFilter === 'awaiting_kaprodi' || statusFilter === 'published'
            ? statusFilter
            : 'all',
    );
    const [publishingId, setPublishingId] = useState<string | null>(null);
    const [publishedNotice, setPublishedNotice] = useState<string | null>(null);

    const filteredLetters =
        activeFilter === 'all'
            ? letters
            : letters.filter((l) => l.status === activeFilter);

    const handlePublish = (letter: OfficialLetterRecord) => {
        setPublishingId(letter.id);
        router.post(
            `/kaprodi/surat/${letter.id}/sahkan`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPublishedNotice(`${letter.letterTypeLabel} (${letter.letterNumber})`);
                },
                onFinish: () => setPublishingId(null),
            },
        );
    };

    return (
        <KaprodiLayout activeMenu="surat" kaprodi={kaprodi}>
            <Head title="Pengesahan SK & Surat Tugas — Kaprodi" />

            <div className="space-y-6 pt-2">
                <div>
                    <h1 className="font-display text-[26px] font-bold text-brand-navy sm:text-[30px]">
                        Pengesahan SK &amp; Surat Tugas Resmi
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84] sm:text-[14px]">
                        Tinjau hasil scan PDF bertandatangan basah yang diunggah oleh Staff Kaprodi. Cukup 1 klik pengesahan per batch surat untuk mendistribusikan ke seluruh Dosen terkait.
                    </p>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-900">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                <FormErrorBanner errors={errors ?? {}} />

                <div className="flex flex-wrap gap-2">
                    {[
                        { key: 'all' as const, label: 'Semua Batch', count: letters.length },
                        {
                            key: 'awaiting_kaprodi' as const,
                            label: 'Menunggu Pengesahan',
                            count: letters.filter((l) => l.status === 'awaiting_kaprodi').length,
                        },
                        {
                            key: 'published' as const,
                            label: 'Terbit & Terdistribusi',
                            count: letters.filter((l) => l.status === 'published').length,
                        },
                    ].map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => setActiveFilter(tab.key)}
                            className={`inline-flex min-h-[40px] items-center gap-2 rounded-full border px-4 py-1.5 text-[12px] font-semibold transition ${
                                activeFilter === tab.key
                                    ? 'border-brand-primary bg-brand-primary text-white shadow-2xs'
                                    : 'border-[#cfdcf4] bg-white text-brand-navy hover:border-brand-primary/50'
                            }`}
                        >
                            <span>{tab.label}</span>
                            <span
                                className={`rounded-full px-1.5 py-0.5 text-[10px] font-bold ${
                                    activeFilter === tab.key
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#e3ecfc] text-brand-primary'
                                }`}
                            >
                                {tab.count}
                            </span>
                        </button>
                    ))}
                </div>

                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.05)]">
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Jenis &amp; Nomor Surat</th>
                                    <th className="px-4 py-3.5">Daftar Mahasiswa</th>
                                    <th className="px-4 py-3.5">Status</th>
                                    <th className="px-6 py-3.5 text-right">Pratinjau &amp; Pengesahan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#edf2fc] text-[13px]">
                                {filteredLetters.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="px-6 py-10 text-center text-[#6f7a91]">
                                            Belum ada batch SK atau Surat Tugas pada filter ini.
                                        </td>
                                    </tr>
                                ) : (
                                    filteredLetters.map((letter) => (
                                        <tr key={letter.id} className="align-top hover:bg-[#f8faff]">
                                            <td className="px-6 py-4">
                                                <div className="flex items-start gap-2.5">
                                                    <FileBadge className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                                    <div>
                                                        <p className="font-bold text-brand-navy">
                                                            {letter.letterTypeLabel}
                                                        </p>
                                                        <p className="text-[12px] font-semibold text-brand-primary">
                                                            {letter.letterNumber}
                                                        </p>
                                                        <p className="mt-0.5 text-[11px] text-[#5c6a84]">
                                                            {letter.periodLabel} · Dibuat oleh {letter.createdByName}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-4 py-4">
                                                <p className="font-semibold text-brand-navy">
                                                    {letter.studentCount} Mahasiswa
                                                </p>
                                                <ul className="mt-1 space-y-0.5 text-[11px] text-[#5c6a84]">
                                                    {letter.items.slice(0, 4).map((it) => (
                                                        <li key={it.candidateId}>
                                                            {it.studentName} ({it.nim})
                                                        </li>
                                                    ))}
                                                    {letter.items.length > 4 && (
                                                        <li className="font-semibold text-brand-primary">
                                                            +{letter.items.length - 4} lainnya
                                                        </li>
                                                    )}
                                                </ul>
                                            </td>
                                            <td className="px-4 py-4">
                                                <span
                                                    className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        letter.status === 'published'
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : letter.status === 'awaiting_kaprodi'
                                                              ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                                              : 'border-amber-200 bg-amber-50 text-amber-800'
                                                    }`}
                                                >
                                                    {letter.status === 'published' ? (
                                                        <CheckCircle2 className="h-3 w-3" />
                                                    ) : (
                                                        <Clock className="h-3 w-3" />
                                                    )}
                                                    <span>{letter.statusLabel}</span>
                                                </span>
                                                {letter.signedFileName && (
                                                    <p className="mt-1.5 text-[11px] text-emerald-700">
                                                        {letter.signedFileName} ({letter.signedFileSize})
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 text-right">
                                                <div className="inline-flex flex-wrap justify-end gap-2">
                                                    <a
                                                        href={`/kaprodi/surat/${letter.id}/draft`}
                                                        className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1.5 text-[11px] font-semibold text-brand-navy hover:bg-slate-50"
                                                    >
                                                        <Download className="h-3.5 w-3.5 text-brand-primary" />
                                                        <span>Draft (.docx)</span>
                                                    </a>

                                                    {letter.signedFileName && (
                                                        <>
                                                            <a
                                                                href={`/kaprodi/surat/${letter.id}/scan?inline=1`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg border border-[#cfdcf4] bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-primary hover:bg-[#e5efff]"
                                                            >
                                                                <Eye className="h-3.5 w-3.5" />
                                                                <span>Lihat Scan PDF</span>
                                                            </a>

                                                            {letter.status === 'awaiting_kaprodi' && (
                                                                <button
                                                                    type="button"
                                                                    disabled={publishingId === letter.id}
                                                                    onClick={() => handlePublish(letter)}
                                                                    className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg bg-[#2b9b71] px-3.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                                                >
                                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                                    <span>
                                                                        {publishingId === letter.id
                                                                            ? 'Mengesahkan...'
                                                                            : 'Sahkan & Distribusikan'}
                                                                    </span>
                                                                </button>
                                                            )}
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <NextStepModal
                open={publishedNotice !== null}
                onClose={() => setPublishedNotice(null)}
                badge="Pengesahan Berhasil"
                title="SK / Surat Tugas Resmi Terbit"
                description={
                    publishedNotice
                        ? `${publishedNotice} telah disahkan dan otomatis didistribusikan ke akun seluruh Dosen terkait.`
                        : ''
                }
                secondaryLabel="Selesai"
            />
        </KaprodiLayout>
    );
}
