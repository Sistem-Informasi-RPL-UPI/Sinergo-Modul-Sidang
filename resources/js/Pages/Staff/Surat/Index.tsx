import { Head, router } from '@inertiajs/react';
import {
    CheckCircle2,
    FilePlus2,
    FileText,
    Printer,
    Upload,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import StaffLayout from '@/Layouts/StaffLayout';
import type {
    OfficialLetterCandidate,
    OfficialLetterRecord,
    OfficialLetterType,
    SharedPageProps,
    StaffSummary,
} from '@/types';

interface StaffSuratProps extends SharedPageProps {
    staff: StaffSummary;
    candidates: Record<OfficialLetterType, OfficialLetterCandidate[]>;
    letters: OfficialLetterRecord[];
    letterTypeLabels: Record<OfficialLetterType, string>;
    typeFilter: string;
    errors?: Record<string, string>;
}

const LETTER_TYPES: OfficialLetterType[] = [
    'sk_pembimbing',
    'st_sempro',
    'st_kelayakan',
    'st_sidang_akhir',
];

export default function StaffSuratIndex({
    staff,
    candidates,
    letters,
    letterTypeLabels,
    typeFilter,
    flash,
    errors,
}: StaffSuratProps) {
    const initialType: OfficialLetterType = LETTER_TYPES.includes(typeFilter as OfficialLetterType)
        ? (typeFilter as OfficialLetterType)
        : 'sk_pembimbing';

    const [selectedType, setSelectedType] = useState<OfficialLetterType>(initialType);
    const [selectedIds, setSelectedIds] = useState<string[]>([]);
    const [letterNumber, setLetterNumber] = useState('B-001/UN40.C1.4.4.1/PK.03.05/2026');
    const [periodLabel, setPeriodLabel] = useState('Periode Berjalan 2026');
    const [eventDateLabel, setEventDateLabel] = useState('');
    const [creating, setCreating] = useState(false);

    const [uploadingId, setUploadingId] = useState<string | null>(null);
    const [scanFiles, setScanFiles] = useState<Record<string, File | null>>({});
    const [nextStepInfo, setNextStepInfo] = useState<{
        title: string;
        badge: string;
        description: string;
    } | null>(null);

    const activeCandidates = candidates[selectedType] ?? [];

    const handleTypeSwitch = (nextType: OfficialLetterType) => {
        setSelectedType(nextType);
        setSelectedIds([]);
        setLetterNumber(
            nextType === 'sk_pembimbing'
                ? '138/UN40.C1/HK.00.03/2026'
                : 'B-287/UN40.C1.4.4.1/PK.03.05/2026',
        );
    };

    const toggleCandidate = (candidateId: string) => {
        setSelectedIds((prev) =>
            prev.includes(candidateId)
                ? prev.filter((id) => id !== candidateId)
                : [...prev, candidateId],
        );
    };

    const toggleSelectAll = () => {
        if (selectedIds.length === activeCandidates.length) {
            setSelectedIds([]);
            return;
        }
        setSelectedIds(activeCandidates.map((c) => c.candidateId));
    };

    const handleCreateBatch = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setCreating(true);
        router.post(
            '/staff/surat',
            {
                letter_type: selectedType,
                letter_number: letterNumber,
                period_label: periodLabel,
                event_date_label: eventDateLabel,
                candidate_ids: selectedIds,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedIds([]);
                    setNextStepInfo({
                        badge: 'Langkah 1 Selesai · Draft Dibuat',
                        title: 'Draft Batch Surat Berhasil Dibuat',
                        description:
                            'Unduh file Draft (.docx) pada tabel daftar batch, cetak untuk meminta tanda tangan basah Wakil Direktur atau Kaprodi, lalu unggah 1 file scan PDF agar dapat disahkan Kaprodi.',
                    });
                },
                onFinish: () => setCreating(false),
            },
        );
    };

    const handleUploadScan = (letterId: string) => {
        const file = scanFiles[letterId];
        if (!file) return;
        setUploadingId(letterId);
        router.post(
            `/staff/surat/${letterId}/unggah-scan`,
            { signed_file: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setScanFiles((prev) => ({ ...prev, [letterId]: null }));
                    setNextStepInfo({
                        badge: 'Langkah 2 Selesai · Menunggu Kaprodi',
                        title: 'Scan PDF Terkirim ke Kaprodi',
                        description:
                            'Scan PDF bertanda tangan basah berhasil disimpan. Menunggu pengesahan 1-klik dari Kaprodi di menu SK & Surat Tugas agar surat terbit otomatis ke Portal Dosen.',
                    });
                },
                onFinish: () => setUploadingId(null),
            },
        );
    };

    return (
        <StaffLayout activeMenu="surat" staff={staff}>
            <Head title="SK & Surat Tugas — Staff Kaprodi" />

            <div className="space-y-6 pt-2">
                <div>
                    <h1 className="font-display text-[26px] font-bold text-brand-navy sm:text-[30px]">
                        SK Pembimbing &amp; Surat Tugas Penguji
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84] sm:text-[14px]">
                        Pilih batch mahasiswa yang telah di-plotting Kaprodi untuk men-generate draft `.docx` kolektif, cetak untuk TTD basah Wakil Direktur, lalu unggah 1 file PDF hasil scan agar disahkan Kaprodi.
                    </p>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-900">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                <FormErrorBanner errors={errors ?? {}} />

                {/* Form Generator Batch Kolektif */}
                <form
                    onSubmit={handleCreateBatch}
                    className="space-y-5 rounded-[20px] border border-brand-sky bg-white p-5 shadow-2xs sm:p-6"
                >
                    <div className="flex flex-wrap gap-2">
                        {LETTER_TYPES.map((t) => {
                            const count = (candidates[t] ?? []).length;
                            const active = selectedType === t;
                            return (
                                <button
                                    key={t}
                                    type="button"
                                    onClick={() => handleTypeSwitch(t)}
                                    className={`inline-flex min-h-[40px] items-center gap-2 rounded-full border px-4 py-1.5 text-[12px] font-semibold transition ${
                                        active
                                            ? 'border-brand-primary bg-brand-primary text-white shadow-2xs'
                                            : 'border-[#cfdcf4] bg-[#f8faff] text-brand-navy hover:border-brand-primary/50'
                                    }`}
                                >
                                    <span>{letterTypeLabels[t]}</span>
                                    <span
                                        className={`rounded-full px-1.5 py-0.5 text-[10px] font-bold ${
                                            active ? 'bg-white/20 text-white' : 'bg-[#e3ecfc] text-brand-primary'
                                        }`}
                                    >
                                        {count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">Nomor Surat</span>
                            <input
                                type="text"
                                required
                                value={letterNumber}
                                onChange={(e) => setLetterNumber(e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:outline-none"
                            />
                        </label>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">Periode / Gelombang</span>
                            <input
                                type="text"
                                required
                                value={periodLabel}
                                onChange={(e) => setPeriodLabel(e.target.value)}
                                placeholder="Contoh: Periode Desember 2026"
                                className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:outline-none"
                            />
                        </label>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">
                                Tanggal Pelaksanaan (Opsional untuk ST Penguji)
                            </span>
                            <input
                                type="text"
                                value={eventDateLabel}
                                onChange={(e) => setEventDateLabel(e.target.value)}
                                placeholder="Contoh: Jumat, 23 Desember 2026"
                                className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:outline-none"
                            />
                        </label>
                    </div>

                    {/* Daftar Kandidat Mahasiswa */}
                    <div className="space-y-3 rounded-[14px] border border-[#dce6fb] bg-[#f8faff] p-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-[13px] font-bold text-brand-navy">
                                Pilih Mahasiswa ({selectedIds.length} dari {activeCandidates.length} terpilih)
                            </p>
                            {activeCandidates.length > 0 && (
                                <button
                                    type="button"
                                    onClick={toggleSelectAll}
                                    className="text-[12px] font-semibold text-brand-primary hover:underline"
                                >
                                    {selectedIds.length === activeCandidates.length
                                        ? 'Batal Pilih Semua'
                                        : 'Pilih Semua'}
                                </button>
                            )}
                        </div>

                        {activeCandidates.length === 0 ? (
                            <p className="py-4 text-center text-[12px] text-[#6f7a91]">
                                Tidak ada antrean mahasiswa baru untuk kategori {letterTypeLabels[selectedType]}.
                            </p>
                        ) : (
                            <div className="max-h-64 space-y-2 overflow-y-auto pr-1">
                                {activeCandidates.map((cand) => {
                                    const checked = selectedIds.includes(cand.candidateId);
                                    return (
                                        <label
                                            key={cand.candidateId}
                                            className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition ${
                                                checked
                                                    ? 'border-brand-primary bg-white shadow-2xs'
                                                    : 'border-[#dce6fb] bg-white/70 hover:bg-white'
                                            }`}
                                        >
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={() => toggleCandidate(cand.candidateId)}
                                                className="mt-1 h-4 w-4 rounded border-[#cfdcf4] text-brand-primary focus:ring-brand-primary"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-[13px] font-bold text-brand-navy">
                                                        {cand.studentName}
                                                    </span>
                                                    <span className="text-[11px] font-semibold text-[#5c6a84]">
                                                        NIM {cand.nim}
                                                    </span>
                                                </div>
                                                <p className="mt-0.5 text-[12px] text-[#354666]">{cand.title}</p>
                                                <p className="mt-1 text-[11px] font-medium text-brand-primary">
                                                    {cand.lecturers.join(' · ')}
                                                </p>
                                            </div>
                                        </label>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={creating || selectedIds.length === 0}
                            className="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-brand-primary px-5 py-2.5 text-[13px] font-semibold text-white transition hover:bg-brand-deep disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <FilePlus2 className="h-4 w-4" />
                            <span>{creating ? 'Membuat Batch...' : 'Generate Draft Batch Surat (.docx)'}</span>
                        </button>
                    </div>
                </form>

                {/* Tabel Batch Surat */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.05)]">
                    <div className="flex flex-wrap items-center justify-between gap-2 px-6 py-4">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Daftar Batch SK &amp; Surat Tugas
                        </h2>
                        <span className="text-[12px] text-[#6f7a91]">{letters.length} batch surat</span>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Surat &amp; Periode</th>
                                    <th className="px-4 py-3.5">Mahasiswa Tercantum</th>
                                    <th className="px-4 py-3.5">Status</th>
                                    <th className="px-6 py-3.5 text-right">Aksi &amp; Scan PDF TTD Basah</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#edf2fc] text-[13px]">
                                {letters.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="px-6 py-10 text-center text-[#6f7a91]">
                                            Belum ada batch SK / Surat Tugas. Pilih mahasiswa pada formulir di atas untuk men-generate draft surat pertama.
                                        </td>
                                    </tr>
                                ) : (
                                    letters.map((letter) => (
                                        <tr key={letter.id} className="align-top hover:bg-[#f8faff]">
                                            <td className="px-6 py-4">
                                                <p className="font-bold text-brand-navy">{letter.letterTypeLabel}</p>
                                                <p className="text-[12px] font-semibold text-brand-primary">
                                                    {letter.letterNumber}
                                                </p>
                                                <p className="mt-0.5 text-[11px] text-[#5c6a84]">{letter.periodLabel}</p>
                                            </td>
                                            <td className="px-4 py-4">
                                                <p className="font-semibold text-brand-navy">
                                                    {letter.studentCount} Mahasiswa
                                                </p>
                                                <ul className="mt-1 space-y-0.5 text-[11px] text-[#5c6a84]">
                                                    {letter.items.slice(0, 3).map((it) => (
                                                        <li key={it.candidateId}>
                                                            {it.studentName} ({it.nim})
                                                        </li>
                                                    ))}
                                                    {letter.items.length > 3 && (
                                                        <li className="font-semibold text-brand-primary">
                                                            +{letter.items.length - 3} lainnya
                                                        </li>
                                                    )}
                                                </ul>
                                            </td>
                                            <td className="px-4 py-4">
                                                <span
                                                    className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        letter.status === 'published'
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : letter.status === 'awaiting_kaprodi'
                                                              ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                                              : 'border-amber-200 bg-amber-50 text-amber-800'
                                                    }`}
                                                >
                                                    {letter.statusLabel}
                                                </span>
                                                {letter.signedFileName && (
                                                    <p className="mt-1.5 text-[11px] text-emerald-700">
                                                        {letter.signedFileName} ({letter.signedFileSize})
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-6 py-4">
                                                <div className="flex flex-col gap-2.5 sm:ml-auto sm:min-w-[270px] sm:max-w-[310px]">
                                                    <a
                                                        href={letter.draftDownloadUrl}
                                                        className="inline-flex min-h-[38px] w-full items-center justify-center gap-2 rounded-xl border border-[#cfdcf4] bg-[#f4f8ff] px-3.5 py-2 text-[12px] font-semibold text-brand-primary transition hover:bg-[#e5efff]"
                                                    >
                                                        <Printer className="h-4 w-4 shrink-0" />
                                                        <span>Unduh Draft (.docx)</span>
                                                    </a>

                                                    {letter.status === 'published' ? (
                                                        <div className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-700">
                                                            <CheckCircle2 className="h-4 w-4 shrink-0" />
                                                            <span>Sudah Terbit ke Dosen</span>
                                                        </div>
                                                    ) : (
                                                        <div className="space-y-2 rounded-xl border border-[#cfdcf4] bg-[#f8faff] p-2.5">
                                                            <label className="flex cursor-pointer items-center justify-between gap-2 rounded-lg border border-dashed border-brand-primary/50 bg-white px-3 py-2 text-[12px] transition hover:border-brand-primary hover:bg-[#f4f8ff]">
                                                                <span className="flex min-w-0 items-center gap-2 text-brand-navy">
                                                                    <FileText className="h-4 w-4 shrink-0 text-brand-primary" />
                                                                    <span className="truncate font-medium">
                                                                        {scanFiles[letter.id]?.name ?? 'Pilih File Scan PDF...'}
                                                                    </span>
                                                                </span>
                                                                <span className="shrink-0 rounded-md border border-[#d6e4fb] bg-[#eef4ff] px-2 py-0.5 text-[10px] font-bold text-brand-primary">
                                                                    Cari
                                                                </span>
                                                                <input
                                                                    type="file"
                                                                    accept=".pdf"
                                                                    onChange={(e) =>
                                                                        setScanFiles((prev) => ({
                                                                            ...prev,
                                                                            [letter.id]: e.target.files?.[0] ?? null,
                                                                        }))
                                                                    }
                                                                    className="sr-only"
                                                                />
                                                            </label>
                                                            <button
                                                                type="button"
                                                                disabled={!scanFiles[letter.id] || uploadingId === letter.id}
                                                                onClick={() => handleUploadScan(letter.id)}
                                                                className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-lg bg-[#16875c] px-3 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
                                                            >
                                                                <Upload className="h-3.5 w-3.5" />
                                                                <span>
                                                                    {uploadingId === letter.id
                                                                        ? 'Mengunggah...'
                                                                        : letter.status === 'awaiting_kaprodi'
                                                                          ? 'Unggah Ulang Scan PDF'
                                                                          : 'Unggah Scan PDF ke Kaprodi'}
                                                                </span>
                                                            </button>
                                                        </div>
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
                open={nextStepInfo !== null}
                onClose={() => setNextStepInfo(null)}
                badge={nextStepInfo?.badge}
                title={nextStepInfo?.title ?? ''}
                description={nextStepInfo?.description ?? ''}
                secondaryLabel="Mengerti"
            />
        </StaffLayout>
    );
}
