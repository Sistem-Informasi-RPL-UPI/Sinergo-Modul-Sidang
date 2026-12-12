import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Award,
    Calculator,
    Calendar,
    CheckCircle2,
    Clock,
    FileCheck,
    FileSearch,
    Info,
    Lock,
    MapPin,
    XCircle,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import EvaluationErrorBanner from '@/Components/Dosen/EvaluationErrorBanner';
import OfficialLetterBanner from '@/Components/Dosen/OfficialLetterBanner';
import RevisionVerificationCard from '@/Components/Dosen/RevisionVerificationCard';
import NextStepModal from '@/Components/NextStepModal';
import DosenLayout from '@/Layouts/DosenLayout';
import { getBoardStatusBadgeClass } from '@/utils/dosenBadgeTone';
import { handleScoreKeyDown, sanitizeScoreInput } from '@/utils/scoreInput';
import type {
    DosenSidangAkhirAssignment,
    LecturerSummary,
    SharedPageProps,
    SidangAkhirDecision,
} from '@/types';

interface SidangAkhirShowProps extends SharedPageProps {
    lecturer: LecturerSummary;
    assignment: DosenSidangAkhirAssignment;
}

const SIDANG_AKHIR_DECISIONS: ReadonlyArray<{
    value: SidangAkhirDecision;
    title: string;
    description: string;
    Icon: typeof CheckCircle2;
}> = [
    {
        value: 'lulus_tanpa_perbaikan',
        title: 'Lulus Tanpa Perbaikan',
        description:
            'Mahasiswa dinyatakan lulus Sidang Akhir tanpa revisi naskah dan dapat langsung mendaftar Yudisium.',
        Icon: Award,
    },
    {
        value: 'lulus_dengan_perbaikan',
        title: 'Lulus Dengan Perbaikan',
        description:
            'Mahasiswa lulus dengan syarat menyelesaikan revisi sesuai catatan dewan penguji sebelum mendaftar Yudisium.',
        Icon: FileCheck,
    },
    {
        value: 'tidak_lulus',
        title: 'Tidak Lulus / Mengulang Sidang',
        description:
            'Capaian produk perangkat lunak atau penguasaan penelitian belum memenuhi standar kelulusan; wajib mengulang Sidang Akhir.',
        Icon: XCircle,
    },
];

function resolveGradeLetterClient(score: number): string {
    if (score >= 86) return 'A';
    if (score >= 81) return 'A-';
    if (score >= 76) return 'B+';
    if (score >= 71) return 'B';
    if (score >= 66) return 'C+';
    if (score >= 60) return 'C';
    if (score >= 50) return 'D';
    return 'E';
}

export default function Show({
    lecturer,
    assignment,
    flash,
}: SidangAkhirShowProps) {
    const isLocked = assignment.decision !== null;

    const form = useForm({
        perbaikan_isi:
            isLocked && assignment.scores.perbaikanIsi !== null ? String(assignment.scores.perbaikanIsi) : '',
        penyajian:
            isLocked && assignment.scores.penyajian !== null ? String(assignment.scores.penyajian) : '',
        mempertahankan:
            isLocked && assignment.scores.mempertahankan !== null
                ? String(assignment.scores.mempertahankan)
                : '',
        etika_bahasa:
            isLocked && assignment.scores.etikaBahasa !== null ? String(assignment.scores.etikaBahasa) : '',
        note_tata_tulis: assignment.notes.tataTulis,
        note_penguasaan_konsep: assignment.notes.penguasaanKonsep,
        note_substansi_penelitian: assignment.notes.substansiPenelitian,
        decision: (assignment.decision ?? 'lulus_dengan_perbaikan') as SidangAkhirDecision,
    });

    const liveExaminerAvg =
        (Number(form.data.perbaikan_isi || 0) +
            Number(form.data.penyajian || 0) +
            Number(form.data.mempertahankan || 0) +
            Number(form.data.etika_bahasa || 0)) /
        4;

    const liveIntegratedScore =
        assignment.supervisorScoreAverage * 0.4 + liveExaminerAvg * 0.6;
    const liveGradeLetter = resolveGradeLetterClient(liveIntegratedScore);
    const [evalSavedModal, setEvalSavedModal] = useState(false);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        form.post(`/dosen/pengujian/sidang-akhir/${assignment.nim}/nilai`, {
            preserveScroll: true,
            onSuccess: () => setEvalSavedModal(true),
        });
    };

    const documentLinks = [
        { type: 'skripsi', label: 'Naskah Skripsi' },
        { type: 'turnitin', label: 'File Turnitin' },
        { type: 'ptesol', label: 'Sertifikat PTESOL' },
        { type: 'kompetensi', label: 'Sertifikat Kompetensi' },
        { type: 'form-revisi', label: 'Form Perbaikan Sidang Akhir (.docx)' },
    ] as const;

    return (
        <DosenLayout activeMenu="pengujian" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title={`Penilaian Sidang Akhir — ${assignment.studentName}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/dosen/pengujian/sidang-akhir"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Daftar Sidang Akhir</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Pengujian Sidang Akhir
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Kelola penugasan dewan penguji ujian tugas akhir mahasiswa: Seminar Proposal, Sidang Kelayakan, dan Sidang Akhir.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                <div className="flex items-start gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff] p-4">
                    <Info className="mt-0.5 h-5 w-5 shrink-0 text-brand-primary" />
                    <div>
                        <p className="text-[13px] font-bold text-brand-navy">
                            Panduan Pelaksanaan Sidang Akhir
                        </p>
                        <p className="mt-0.5 text-[12px] leading-relaxed text-[#4f5d78]">
                            Komponen penilaian menguji orisinalitas riset, kematangan produk perangkat lunak, capaian naskah final, serta penguasaan wawasan komputasi secara komprehensif. Nilai akhir diintegrasikan otomatis dari akumulasi nilai pembimbing (40%) dan dewan penguji (60%).
                        </p>
                    </div>
                </div>

                <OfficialLetterBanner
                    letter={assignment.officialLetter}
                    titleLabel="Surat Tugas Penguji Sidang Akhir"
                />

                {/* Identitas, Jadwal, Dewan Pembimbing & Penguji */}
                <section className="space-y-5 rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="grid grid-cols-1 gap-5 xl:grid-cols-12">
                        <div className="min-w-0 space-y-4 xl:col-span-8">
                            <div>
                                <p className="text-[11px] font-semibold text-[#5c6a84]">
                                    Identitas Peserta Sidang ·{' '}
                                    <span className="font-bold text-brand-navy">
                                        NIM {assignment.nim}
                                    </span>
                                </p>
                                <h2 className="mt-1 font-display text-[22px] font-bold text-brand-navy">
                                    {assignment.studentName}
                                </h2>
                                <p className="text-[12px] text-[#6f7a91]">
                                    {assignment.studyProgram}
                                </p>
                            </div>

                            <div className="rounded-[14px] border border-[#dce6fb] bg-brand-card-soft p-4">
                                <p className="text-[10px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                                    JUDUL SKRIPSI
                                </p>
                                <p className="mt-1 text-[14px] font-bold leading-snug text-brand-navy">
                                    &ldquo;{assignment.thesisTitle}&rdquo;
                                </p>
                                <p className="mt-2 text-[11px] text-[#5c6a84]">
                                    Bidang Minat / Lab:{' '}
                                    <span className="font-semibold text-brand-primary">
                                        {assignment.researchField}
                                    </span>
                                </p>
                            </div>

                            <div className="flex flex-wrap gap-2.5">
                                {documentLinks.map((doc) => (
                                    <a
                                        key={doc.type}
                                        href={`/dosen/pengujian/sidang-akhir/${assignment.nim}/dokumen/${doc.type}`}
                                        className="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-[#cfdcf4] bg-white px-3.5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                    >
                                        <FileSearch className="h-4 w-4 text-brand-primary" />
                                        <span>{doc.label}</span>
                                    </a>
                                ))}
                            </div>
                        </div>

                        <div className="min-w-0 rounded-[16px] border border-[#dce6fb] bg-[#f8faff] p-4 xl:col-span-4">
                            <p className="text-[11px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                                JADWAL &amp; LOKASI SIDANG
                            </p>
                            <div className="mt-3 space-y-2.5 text-[12px] text-brand-navy">
                                <p className="flex items-center gap-2 font-bold">
                                    <Calendar className="h-4 w-4 shrink-0 text-brand-primary" />
                                    <span>{assignment.schedule.dateLabel}</span>
                                </p>
                                <p className="flex items-center gap-2">
                                    <Clock className="h-4 w-4 shrink-0 text-brand-primary" />
                                    <span>{assignment.schedule.timeSlot}</span>
                                </p>
                                <p className="flex items-start gap-2">
                                    <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                    <span>{assignment.schedule.roomName}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-5 xl:grid-cols-2">
                        <div className="rounded-[16px] border border-[#dce6fb] bg-[#f8faff] p-4">
                            <p className="text-[11px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                                DEWAN PEMBIMBING (BOBOT 40%)
                            </p>
                            <div className="mt-3 space-y-2.5">
                                {assignment.supervisors.map((sup) => (
                                    <div
                                        key={sup.order}
                                        className="flex items-start gap-3 rounded-xl border border-[#e3ecfc] bg-white p-3"
                                    >
                                        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-navy text-[11px] font-bold text-white">
                                            {sup.order}
                                        </span>
                                        <div>
                                            <p className="text-[12px] font-bold text-brand-navy">
                                                {sup.name}
                                            </p>
                                            <p className="text-[11px] text-[#6f7a91]">
                                                {sup.roleLabel}
                                            </p>
                                            <span
                                                className={`mt-1 inline-block rounded-md border px-2 py-0.5 text-[10px] font-semibold ${getBoardStatusBadgeClass(sup.statusLabel)}`}
                                            >
                                                {sup.statusLabel}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                            <p className="mt-3 text-[11px] text-[#6f7a91]">
                                Rata-rata Nilai Pembimbing saat ini:{' '}
                                <span className="font-bold text-brand-navy">
                                    {assignment.supervisorScoreAverage.toFixed(2)}
                                </span>{' '}
                                (berkontribusi 40% pada Nilai Mutu akhir).
                            </p>
                        </div>

                        <div className="rounded-[16px] border border-[#dce6fb] bg-[#f8faff] p-4">
                            <p className="text-[11px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                                DEWAN PENGUJI (BOBOT 60%)
                            </p>
                            <div className="mt-3 space-y-2.5">
                                {assignment.examiners.map((examiner) => (
                                    <div
                                        key={examiner.order}
                                        className={`flex items-start gap-3 rounded-xl border p-3 ${
                                            examiner.isCurrentUser
                                                ? 'border-brand-primary bg-white shadow-2xs'
                                                : 'border-[#e3ecfc] bg-white'
                                        }`}
                                    >
                                        <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-primary text-[11px] font-bold text-white">
                                            {examiner.order}
                                        </span>
                                        <div>
                                            <p className="text-[12px] font-bold text-brand-navy">
                                                {examiner.name}
                                            </p>
                                            <p className="text-[11px] text-[#6f7a91]">
                                                {examiner.roleLabel}
                                            </p>
                                            <span
                                                className={`mt-1 inline-block rounded-md border px-2 py-0.5 text-[10px] font-semibold ${getBoardStatusBadgeClass(examiner.statusLabel)}`}
                                            >
                                                {examiner.statusLabel}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                            <p className="mt-3 text-[11px] text-[#6f7a91]">
                                Kewenangan: Penilaian mandiri. Nilai akhir &amp; huruf mutu diintegrasikan dan dirilis ke mahasiswa setelah seluruh penguji mengunci nilai.
                            </p>
                        </div>
                    </div>
                </section>

                {/* Form Penilaian */}
                <form onSubmit={handleSubmit} className="space-y-6">
                    <section className="overflow-hidden rounded-[20px] border border-[#dce6fb] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.04)]">
                        <div className="flex flex-col gap-2 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div>
                                <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                    Rubrik Penilaian Objektif
                                </h2>
                                <p className="text-[12px] text-[#6f7a91]">
                                    Rentang penilaian tiap komponen adalah skala 0 — 100.
                                </p>
                            </div>
                            <span className="inline-flex w-fit items-center gap-1.5 rounded-lg border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-navy">
                                <Calculator className="h-3.5 w-3.5 text-brand-primary" />
                                <span>Sistem Kalkulasi: Rata-rata Otomatis</span>
                            </span>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[640px] text-left">
                                <thead>
                                    <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                        <th className="w-12 px-4 py-3.5 text-center">No</th>
                                        <th className="px-4 py-3.5">Komponen Aspek Penilaian</th>
                                        <th className="w-40 px-6 py-3.5 text-right">Nilai (0–100)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">1</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Perbaikan Isi Skripsi
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <input
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                max={100}
                                                step="any"
                                                required
                                                placeholder="0 - 100"
                                                disabled={isLocked}
                                                value={form.data.perbaikan_isi}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('perbaikan_isi', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.perbaikan_isi && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.perbaikan_isi}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">2</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Penyajian Skripsi
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <input
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                max={100}
                                                step="any"
                                                required
                                                placeholder="0 - 100"
                                                disabled={isLocked}
                                                value={form.data.penyajian}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('penyajian', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.penyajian && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.penyajian}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">3</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Mempertahankan Skripsi
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <input
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                max={100}
                                                step="any"
                                                required
                                                placeholder="0 - 100"
                                                disabled={isLocked}
                                                value={form.data.mempertahankan}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('mempertahankan', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.mempertahankan && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.mempertahankan}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">4</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Etika dan Berbahasa Indonesia
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <input
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                max={100}
                                                step="any"
                                                required
                                                placeholder="0 - 100"
                                                disabled={isLocked}
                                                value={form.data.etika_bahasa}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('etika_bahasa', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.etika_bahasa && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.etika_bahasa}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr className="bg-brand-primary text-white">
                                        <td colSpan={2} className="px-6 py-3.5 text-[12px] font-bold">
                                            Rata-Rata Penguji ({liveExaminerAvg.toFixed(2)}) · Pratinjau Nilai Akhir Terintegrasi (40% Pembimbing + 60% Penguji)
                                        </td>
                                        <td className="px-6 py-3.5 text-right font-display text-[19px] font-bold">
                                            {liveIntegratedScore.toFixed(2)} ({liveGradeLetter})
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section className="space-y-4 rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                        <div>
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Catatan Kritis &amp; Rekomendasi Perbaikan Naskah
                            </h2>
                            <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                                Wajib diisi oleh penguji sebagai rujukan perbaikan akhir mahasiswa sebelum Yudisium.
                            </p>
                        </div>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">
                                1. Tata Tulis &amp; Sistematika
                            </span>
                            <textarea
                                rows={3}
                                disabled={isLocked}
                                value={form.data.note_tata_tulis}
                                onChange={(e) => form.setData('note_tata_tulis', e.target.value)}
                                className="mt-1.5 w-full rounded-[14px] border border-[#b7ccf2] bg-white p-3.5 text-[12px] leading-relaxed text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                            />
                            {form.errors.note_tata_tulis && (
                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                    {form.errors.note_tata_tulis}
                                </p>
                            )}
                        </label>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">
                                2. Penguasaan Konsep &amp; Kematangan Produk
                            </span>
                            <textarea
                                rows={3}
                                disabled={isLocked}
                                value={form.data.note_penguasaan_konsep}
                                onChange={(e) => form.setData('note_penguasaan_konsep', e.target.value)}
                                className="mt-1.5 w-full rounded-[14px] border border-[#b7ccf2] bg-white p-3.5 text-[12px] leading-relaxed text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                            />
                            {form.errors.note_penguasaan_konsep && (
                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                    {form.errors.note_penguasaan_konsep}
                                </p>
                            )}
                        </label>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">
                                3. Substansi Penelitian &amp; Simpulan
                            </span>
                            <textarea
                                rows={3}
                                disabled={isLocked}
                                value={form.data.note_substansi_penelitian}
                                onChange={(e) => form.setData('note_substansi_penelitian', e.target.value)}
                                className="mt-1.5 w-full rounded-[14px] border border-[#b7ccf2] bg-white p-3.5 text-[12px] leading-relaxed text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                            />
                            {form.errors.note_substansi_penelitian && (
                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                    {form.errors.note_substansi_penelitian}
                                </p>
                            )}
                        </label>
                    </section>

                    <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Keputusan Kelulusan Sidang Akhir
                        </h2>
                        <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                            Pilih salah satu status kelulusan akhir skripsi mahasiswa.
                        </p>

                        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                            {SIDANG_AKHIR_DECISIONS.map((option) => {
                                const selected = form.data.decision === option.value;
                                const Icon = option.Icon;
                                return (
                                    <label
                                        key={option.value}
                                        className={`relative flex cursor-pointer flex-col rounded-[16px] border p-4 transition ${
                                            selected
                                                ? 'border-brand-navy bg-[#f8faff] ring-1 ring-brand-navy'
                                                : 'border-[#dce6fb] bg-white hover:border-brand-sky-border'
                                        } ${isLocked ? 'cursor-default opacity-90' : ''}`}
                                    >
                                        <input
                                            type="radio"
                                            name="decision"
                                            value={option.value}
                                            checked={selected}
                                            disabled={isLocked}
                                            onChange={() => form.setData('decision', option.value)}
                                            className="sr-only"
                                        />
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <Icon className="h-4 w-4 text-brand-navy" />
                                            </div>
                                            <span
                                                className={`h-4 w-4 shrink-0 rounded-full border-2 ${
                                                    selected
                                                        ? 'border-brand-navy bg-brand-navy'
                                                        : 'border-[#b9c7e2] bg-white'
                                                }`}
                                            />
                                        </div>
                                        <p className="mt-3 text-[13px] font-bold text-brand-navy">
                                            {option.title}
                                        </p>
                                        <p className="mt-1 text-[11px] leading-relaxed text-[#5c6a84]">
                                            {option.description}
                                        </p>
                                    </label>
                                );
                            })}
                        </div>
                        {form.errors.decision && (
                            <p className="mt-3 text-[11px] font-medium text-rose-600">
                                {form.errors.decision}
                            </p>
                        )}
                    </section>

                    <EvaluationErrorBanner errors={form.errors} />

                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Link
                            href="/dosen/pengujian/sidang-akhir"
                            className="inline-flex min-h-[42px] items-center rounded-[10px] border border-[#cfdcf4] bg-white px-5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                        >
                            Kembali
                        </Link>
                        {isLocked ? (
                            <span className="inline-flex min-h-[42px] items-center gap-2 rounded-[10px] border border-emerald-200 bg-emerald-50 px-5 py-2 text-[12px] font-bold text-emerald-700">
                                <Lock className="h-4 w-4" />
                                <span>Penilaian Terkunci ({assignment.submittedAt})</span>
                            </span>
                        ) : (
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="inline-flex min-h-[42px] items-center gap-2 rounded-[10px] bg-[#2b9b71] px-5 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                <span>
                                    {form.processing ? 'Menyimpan...' : 'Simpan & Kunci Penilaian'}
                                </span>
                            </button>
                        )}
                    </div>
                </form>

                {(assignment.status === 'awaiting_revision' ||
                    assignment.revision !== null ||
                    assignment.decision === 'lulus_dengan_perbaikan') && (
                    <RevisionVerificationCard
                        title="Verifikasi Berkas Perbaikan Akhir (Pra-Yudisium)"
                        description="Tinjau berkas perbaikan akhir yang diunggah mahasiswa sebelum membuka akses pendaftaran Yudisium."
                        unlockTargetLabel="Pendaftaran Yudisium"
                        revision={assignment.revision}
                        downloadUrl={`/dosen/pengujian/sidang-akhir/${assignment.nim}/dokumen/revisi`}
                        verifyUrl={`/dosen/pengujian/sidang-akhir/${assignment.nim}/verifikasi-revisi`}
                    />
                )}
            </div>

            <NextStepModal
                open={evalSavedModal}
                onClose={() => setEvalSavedModal(false)}
                badge="Evaluasi Sidang Akhir"
                title="Penilaian Berhasil Dikunci"
                description={`Penilaian Sidang Akhir untuk ${assignment.studentName} telah disimpan. Nilai akhir akan terintegrasi otomatis setelah seluruh penguji dan pembimbing mengunci nilai.`}
                primaryAction={{ label: 'Kembali ke Daftar Sidang Akhir', href: '/dosen/pengujian/sidang-akhir' }}
                secondaryLabel="Tetap di Halaman"
            />
        </DosenLayout>
    );
}
