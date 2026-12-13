import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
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
    DosenKelayakanAssignment,
    KelayakanDecision,
    LecturerSummary,
    SharedPageProps,
} from '@/types';

interface KelayakanShowProps extends SharedPageProps {
    lecturer: LecturerSummary;
    assignment: DosenKelayakanAssignment;
}

const KELAYAKAN_DECISIONS: ReadonlyArray<{
    value: KelayakanDecision;
    title: string;
    description: string;
    Icon: typeof CheckCircle2;
}> = [
    {
        value: 'layak_tanpa_perbaikan',
        title: 'Layak Tanpa Perbaikan',
        description:
            'Mahasiswa langsung memenuhi syarat maju ke Sidang Akhir tanpa revisi naskah.',
        Icon: CheckCircle2,
    },
    {
        value: 'layak_perbaikan_minor',
        title: 'Layak Perbaikan Minor',
        description:
            'Layak maju Sidang Akhir setelah memperbaiki penulisan dan kelengkapan teknis minor.',
        Icon: FileCheck,
    },
    {
        value: 'layak_perbaikan_mayor',
        title: 'Layak Perbaikan Mayor',
        description:
            'Wajib menyelesaikan revisi substansi metodologi atau implementasi sebelum mendaftar Sidang Akhir.',
        Icon: AlertTriangle,
    },
    {
        value: 'tidak_layak',
        title: 'Tidak Layak / Uji Ulang',
        description:
            'Capaian perangkat lunak < 75% atau terdapat kelemahan mendasar; wajib mengulang Sidang Kelayakan.',
        Icon: XCircle,
    },
];

export default function Show({
    lecturer,
    assignment,
    flash,
}: KelayakanShowProps) {
    const isLocked = assignment.decision !== null;

    const form = useForm({
        tata_tulis: isLocked && assignment.scores.tataTulis !== null ? String(assignment.scores.tataTulis) : '',
        penguasaan_konsep:
            isLocked && assignment.scores.penguasaanKonsep !== null
                ? String(assignment.scores.penguasaanKonsep)
                : '',
        substansi_penelitian:
            isLocked && assignment.scores.substansiPenelitian !== null
                ? String(assignment.scores.substansiPenelitian)
                : '',
        note_tata_tulis: assignment.notes.tataTulis,
        note_penguasaan_konsep: assignment.notes.penguasaanKonsep,
        note_substansi_penelitian: assignment.notes.substansiPenelitian,
        decision: (assignment.decision ?? 'layak_perbaikan_minor') as KelayakanDecision,
    });

    const liveAverage = (
        (Number(form.data.tata_tulis || 0) +
            Number(form.data.penguasaan_konsep || 0) +
            Number(form.data.substansi_penelitian || 0)) /
        3
    ).toFixed(2);

    const needsRevision =
        assignment.decision === 'layak_perbaikan_minor' ||
        assignment.decision === 'layak_perbaikan_mayor';
    const [evalSavedModal, setEvalSavedModal] = useState(false);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        form.post(`/dosen/pengujian/sidang-kelayakan/${assignment.nim}/nilai`, {
            preserveScroll: true,
            onSuccess: () => setEvalSavedModal(true),
        });
    };

    const documentLinks = [
        { type: 'draft', label: 'Draft Skripsi' },
        { type: 'turnitin', label: 'File Turnitin' },
        { type: 'kartu-bimbingan', label: 'Kartu Bimbingan' },
        { type: 'transkrip', label: 'Transkrip Nilai' },
        { type: 'form-revisi', label: 'Form Catatan Perbaikan (.docx)' },
    ] as const;

    return (
        <DosenLayout activeMenu="pengujian" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title={`Penilaian Sidang Kelayakan — ${assignment.studentName}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/dosen/pengujian/sidang-kelayakan"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Daftar Sidang Kelayakan</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Penilaian Sidang Kelayakan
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
                            Panduan Pelaksanaan Sidang Kelayakan
                        </p>
                        <p className="mt-0.5 text-[12px] leading-relaxed text-[#4f5d78]">
                            Sidang Kelayakan memvalidasi kemajuan penulisan skripsi, kedalaman penguasaan landasan teoritis serta metodologi penelitian, fungsionalitas prototipe perangkat lunak, dan kapabilitas argumentasi akademik sebelum persetujuan maju ke Sidang Akhir.
                        </p>
                    </div>
                </div>

                <OfficialLetterBanner
                    letter={assignment.officialLetter}
                    titleLabel="Surat Tugas Penguji Sidang Kelayakan"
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
                                        href={`/dosen/pengujian/sidang-kelayakan/${assignment.nim}/dokumen/${doc.type}`}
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
                                DEWAN PEMBIMBING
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
                                Pada Sidang Kelayakan, penilaian resmi ditetapkan oleh Dewan Penguji. Pembimbing mendampingi dan mengonfirmasi kelayakan revisi sebelum Sidang Akhir.
                            </p>
                        </div>

                        <div className="rounded-[16px] border border-[#dce6fb] bg-[#f8faff] p-4">
                            <p className="text-[11px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                                DEWAN PENGUJI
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
                                Kewenangan: Penilaian mandiri. Rata-rata akhir dikalkulasi otomatis dan melepas halaman Hasil &amp; Perbaikan di Portal Mahasiswa setelah seluruh penguji mengunci nilai.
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
                                    Rentang penilaian tiap aspek adalah skala 0 — 100.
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
                                            Tata Tulis (Kepatuhan pada Format &amp; Sistematika Penyajian Draft Skripsi)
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
                                                value={form.data.tata_tulis}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('tata_tulis', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.tata_tulis && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.tata_tulis}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">2</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Penguasaan Konsep/Teori Dasar (Urgensi, Research Gap, Tinjauan Pustaka, Kerangka Berpikir)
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
                                                value={form.data.penguasaan_konsep}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('penguasaan_konsep', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.penguasaan_konsep && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.penguasaan_konsep}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">3</td>
                                        <td className="px-4 py-4 font-semibold text-brand-navy">
                                            Substansi Penelitian (Ketepatan Metodologi, Kualitas Implementasi Prototipe, Validitas Analisis)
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
                                                value={form.data.substansi_penelitian}
                                                onKeyDown={handleScoreKeyDown}
                                                onChange={(e) => {
                                                    const next = sanitizeScoreInput(e.target.value);
                                                    if (next !== null) {
                                                        form.setData('substansi_penelitian', next);
                                                    }
                                                }}
                                                className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                            />
                                            {form.errors.substansi_penelitian && (
                                                <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                    {form.errors.substansi_penelitian}
                                                </p>
                                            )}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr className="bg-brand-primary text-white">
                                        <td colSpan={2} className="px-6 py-3.5 text-[12px] font-bold">
                                            Rata-Rata Skor Penguji (3 Aspek Penilaian)
                                        </td>
                                        <td className="px-6 py-3.5 text-right font-display text-[20px] font-bold">
                                            {liveAverage}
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
                                Catatan per aspek akan ditampilkan langsung pada halaman Hasil &amp; Perbaikan mahasiswa.
                            </p>
                        </div>

                        <label className="block">
                            <span className="text-[12px] font-bold text-brand-navy">1. Tata Tulis</span>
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
                                2. Penguasaan Konsep / Teori Dasar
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
                                3. Substansi Penelitian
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
                            Keputusan Rekomendasi Kelayakan
                        </h2>
                        <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                            Pilih salah satu status rekomendasi kelayakan naskah tugas akhir menuju Sidang Akhir.
                        </p>

                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {KELAYAKAN_DECISIONS.map((option) => {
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
                            href="/dosen/pengujian/sidang-kelayakan"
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

                {(needsRevision ||
                    assignment.status === 'awaiting_revision' ||
                    assignment.revision !== null) && (
                    <RevisionVerificationCard
                        title="Verifikasi Berkas Perbaikan Skripsi (Pasca-Kelayakan)"
                        description="Tinjau berkas revisi Sidang Kelayakan yang diunggah mahasiswa sebelum membuka akses pendaftaran Sidang Akhir."
                        unlockTargetLabel="Pendaftaran Sidang Akhir"
                        revision={assignment.revision}
                        downloadUrl={`/dosen/pengujian/sidang-kelayakan/${assignment.nim}/dokumen/revisi`}
                        verifyUrl={`/dosen/pengujian/sidang-kelayakan/${assignment.nim}/verifikasi-revisi`}
                    />
                )}
            </div>

            <NextStepModal
                open={evalSavedModal}
                onClose={() => setEvalSavedModal(false)}
                badge="Evaluasi Sidang Kelayakan"
                title="Penilaian Berhasil Dikunci"
                description={`Penilaian Sidang Kelayakan untuk ${assignment.studentName} telah disimpan. Langkah selanjutnya, tinjau berkas perbaikan mahasiswa apabila terdapat catatan revisi.`}
                primaryAction={{ label: 'Kembali ke Daftar Kelayakan', href: '/dosen/pengujian/sidang-kelayakan' }}
                secondaryLabel="Tetap di Halaman"
            />
        </DosenLayout>
    );
}
