import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Calculator,
    CheckCircle2,
    FileCheck,
    FileSearch,
    Info,
    Lock,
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
    DosenSemproAssignment,
    LecturerSummary,
    SemproDecision,
    SharedPageProps,
} from '@/types';

interface SemproShowProps extends SharedPageProps {
    lecturer: LecturerSummary;
    assignment: DosenSemproAssignment;
}

const RUBRIC_ROWS = [
    {
        number: 1,
        field: 'relevance' as const,
        label: 'Judul dan Relevansi dengan Bidang Program Studi',
        weight: 10,
    },
    {
        number: 2,
        field: 'problem_analysis' as const,
        label: 'Analisis Permasalahan dan Solusi',
        weight: 10,
    },
    {
        number: 3,
        field: 'literature_gap' as const,
        label: 'Landasan Teori, Gap Penelitian dan Referensi',
        weight: 25,
    },
    {
        number: 4,
        field: 'methodology' as const,
        label: 'Metodologi Penelitian',
        weight: 25,
    },
    {
        number: 5,
        field: 'writing_quality' as const,
        label: 'Kualitas Proposal / Tulisan',
        weight: 30,
    },
] as const;

const DECISION_OPTIONS: ReadonlyArray<{
    value: SemproDecision;
    title: string;
    description: string;
    Icon: typeof CheckCircle2;
}> = [
    {
        value: 'pass_no_revision',
        title: 'Layak Lanjut Tanpa Revisi',
        description:
            'Proposal sangat matang dan siap langsung ke tahap bimbingan & pengembangan skripsi.',
        Icon: CheckCircle2,
    },
    {
        value: 'pass_with_revision',
        title: 'Layak Lanjut Dengan Revisi',
        description:
            'Proposal disetujui dengan perbaikan berkas sesuai catatan penguji sebelum melanjutkan ke tahap berikutnya.',
        Icon: FileCheck,
    },
    {
        value: 'fail_reapply',
        title: 'Tidak Layak / Uji Ulang',
        description:
            'Metodologi atau topik dinilai belum memadai; mahasiswa wajib mendaftar ulang proposal baru.',
        Icon: XCircle,
    },
];

export default function Show({
    lecturer,
    assignment,
    flash,
}: SemproShowProps) {
    const isLocked = assignment.decision !== null;
    const [evalSavedModal, setEvalSavedModal] = useState(false);

    const form = useForm({
        relevance: isLocked && assignment.scores.relevance !== null ? String(assignment.scores.relevance) : '',
        problem_analysis:
            isLocked && assignment.scores.problemAnalysis !== null
                ? String(assignment.scores.problemAnalysis)
                : '',
        literature_gap:
            isLocked && assignment.scores.literatureGap !== null
                ? String(assignment.scores.literatureGap)
                : '',
        methodology:
            isLocked && assignment.scores.methodology !== null ? String(assignment.scores.methodology) : '',
        writing_quality:
            isLocked && assignment.scores.writingQuality !== null
                ? String(assignment.scores.writingQuality)
                : '',
        note: assignment.note,
        decision: (assignment.decision ?? 'pass_with_revision') as SemproDecision,
    });

    const weightedValues = RUBRIC_ROWS.map((row) => ({
        ...row,
        raw: Number(form.data[row.field] || 0),
        weighted: (Number(form.data[row.field] || 0) * row.weight) / 100,
    }));

    const liveTotalScore = weightedValues
        .reduce((acc, row) => acc + row.weighted, 0)
        .toFixed(2);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        form.post(`/dosen/pengujian/seminar-proposal/${assignment.nim}/nilai`, {
            preserveScroll: true,
            onSuccess: () => setEvalSavedModal(true),
        });
    };

    const wordCount = form.data.note
        .trim()
        .split(/\s+/)
        .filter(Boolean).length;

    return (
        <DosenLayout activeMenu="pengujian" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title={`Penilaian Sempro — ${assignment.studentName}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/dosen/pengujian/seminar-proposal"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Daftar Seminar Proposal</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Pengujian Seminar Proposal (Desk Evaluation)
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

                {/* Panduan Pelaksanaan */}
                <div className="flex items-start gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff] p-4">
                    <Info className="mt-0.5 h-5 w-5 shrink-0 text-brand-primary" />
                    <div>
                        <p className="text-[13px] font-bold text-brand-navy">
                            Panduan Pelaksanaan Desk Evaluation
                        </p>
                        <p className="mt-0.5 text-[12px] leading-relaxed text-[#4f5d78]">
                            Seminar Proposal pada Program Studi Rekayasa Perangkat Lunak diselenggarakan melalui metode telaah mendalam berkas. Bapak/Ibu Dewan Penguji diharapkan mencermati seluruh rubrik penilaian. Penilaian bersifat independen dan komprehensif.
                        </p>
                    </div>
                </div>

                <OfficialLetterBanner
                    letter={assignment.officialLetter}
                    titleLabel="Surat Tugas Penguji Seminar Proposal"
                />

                {/* Identitas Peserta & Dewan Penguji */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                        <div className="min-w-0 space-y-4 xl:col-span-7">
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
                                    JUDUL NASKAH PROPOSAL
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

                            <div className="flex flex-wrap gap-3">
                                <a
                                    href={`/dosen/pengujian/seminar-proposal/${assignment.nim}/dokumen/proposal`}
                                    className="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                >
                                    <FileSearch className="h-4 w-4 text-brand-primary" />
                                    <span>File Proposal</span>
                                </a>
                                <a
                                    href={`/dosen/pengujian/seminar-proposal/${assignment.nim}/dokumen/turnitin`}
                                    className="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                >
                                    <FileSearch className="h-4 w-4 text-brand-primary" />
                                    <span>File Turnitin</span>
                                </a>
                            </div>
                        </div>

                        <div className="min-w-0 rounded-[16px] border border-[#dce6fb] bg-[#f8faff] p-4 xl:col-span-5">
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
                                        <div className="min-w-0">
                                            <p className="text-[12px] font-bold text-brand-navy">
                                                {examiner.name}
                                            </p>
                                            <p className="text-[11px] text-[#6f7a91]">
                                                {examiner.roleLabel}
                                            </p>
                                            <span
                                                className={`mt-1.5 inline-block rounded-md border px-2 py-0.5 text-[10px] font-semibold ${getBoardStatusBadgeClass(examiner.statusLabel)}`}
                                            >
                                                {examiner.statusLabel}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                            <p className="mt-3 text-[11px] leading-relaxed text-[#6f7a91]">
                                Kewenangan: Penilaian mandiri. Rata-rata akhir dikalkulasi otomatis oleh sistem dan memicu hasil di Portal Mahasiswa setelah seluruh penguji mengunci nilai.
                            </p>
                        </div>
                    </div>
                </section>

                {/* Form Rubrik Penilaian, Catatan, & Keputusan */}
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
                                <span>Sistem Kalkulasi: Terbobot Otomatis</span>
                            </span>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[680px] text-left">
                                <thead>
                                    <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                        <th className="w-12 px-4 py-3.5 text-center">No</th>
                                        <th className="px-4 py-3.5">Komponen Aspek Penilaian</th>
                                        <th className="w-24 px-4 py-3.5 text-center">Bobot</th>
                                        <th className="w-32 px-4 py-3.5 text-center">Nilai (0–100)</th>
                                        <th className="w-36 px-6 py-3.5 text-right">Skor Terbobot</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                    {weightedValues.map((row) => (
                                        <tr key={row.field}>
                                            <td className="px-4 py-4 text-center font-bold text-[#4f5d78]">
                                                {row.number}
                                            </td>
                                            <td className="px-4 py-4 font-semibold text-brand-navy">
                                                {row.label}
                                            </td>
                                            <td className="px-4 py-4 text-center font-bold text-brand-navy">
                                                {row.weight}%
                                            </td>
                                            <td className="px-4 py-4 text-center">
                                                <input
                                                    type="number"
                                                    inputMode="decimal"
                                                    min={0}
                                                    max={100}
                                                    step="any"
                                                    required
                                                    placeholder="0 - 100"
                                                    disabled={isLocked}
                                                    value={form.data[row.field]}
                                                    onKeyDown={handleScoreKeyDown}
                                                    onChange={(e) => {
                                                        const next = sanitizeScoreInput(e.target.value);
                                                        if (next !== null) {
                                                            form.setData(row.field, next);
                                                        }
                                                    }}
                                                    className="w-24 rounded-lg border border-[#b7ccf2] bg-white px-2.5 py-1.5 text-center font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                                />
                                                {form.errors[row.field] && (
                                                    <p className="mt-1 text-[11px] font-medium text-rose-600">
                                                        {form.errors[row.field]}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-6 py-4 text-right font-bold text-brand-navy">
                                                {row.weighted.toFixed(2)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                                <tfoot>
                                    <tr className="bg-brand-primary text-white">
                                        <td colSpan={2} className="px-6 py-3.5 text-[12px] font-bold">
                                            Akumulasi Bobot Keseluruhan
                                        </td>
                                        <td className="px-4 py-3.5 text-center text-[12px] font-bold">
                                            100%
                                        </td>
                                        <td className="px-4 py-3.5 text-center text-[11px] font-semibold">
                                            Nilai Akhir:
                                        </td>
                                        <td className="px-6 py-3.5 text-right font-display text-[20px] font-bold">
                                            {liveTotalScore}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Catatan Kritis &amp; Rekomendasi Perbaikan Naskah
                        </h2>
                        <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                            Wajib diisi oleh penguji sebagai rujukan revisi proposal bagi mahasiswa.
                        </p>

                        <div className="mt-4">
                            <div className="flex items-center justify-between text-[12px] font-bold text-brand-navy">
                                <label htmlFor="sempro-note">Catatan Penguji</label>
                                <span className="text-[11px] font-normal text-[#6f7a91]">
                                    {wordCount} / Maks. 500 kata
                                </span>
                            </div>
                            <textarea
                                id="sempro-note"
                                rows={4}
                                disabled={isLocked}
                                value={form.data.note}
                                onChange={(e) => form.setData('note', e.target.value)}
                                className="mt-2 w-full rounded-[14px] border border-[#b7ccf2] bg-white p-3.5 text-[12px] leading-relaxed text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                            />
                            {form.errors.note && (
                                <p className="mt-1.5 text-[11px] font-medium text-rose-600">
                                    {form.errors.note}
                                </p>
                            )}
                        </div>
                    </section>

                    <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Keputusan Rekomendasi Kelayakan
                        </h2>
                        <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                            Pilih salah satu status rekomendasi kelayakan naskah tugas akhir.
                        </p>

                        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                            {DECISION_OPTIONS.map((option) => {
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
                                                className={`h-4 w-4 rounded-full border-2 ${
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
                            href="/dosen/pengujian/seminar-proposal"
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

                {/* Card Verifikasi Revisi Pasca-Sempro */}
                {(assignment.status === 'awaiting_revision' ||
                    assignment.revision !== null ||
                    assignment.decision === 'pass_with_revision') && (
                    <RevisionVerificationCard
                        title="Verifikasi Berkas Perbaikan Proposal"
                        description="Tinjau berkas perbaikan proposal yang diunggah mahasiswa sebelum membuka akses Bimbingan & Sidang Kelayakan."
                        unlockTargetLabel="Tahap Bimbingan & Sidang Kelayakan"
                        revision={assignment.revision}
                        downloadUrl={`/dosen/pengujian/seminar-proposal/${assignment.nim}/dokumen/revisi`}
                        verifyUrl={`/dosen/pengujian/seminar-proposal/${assignment.nim}/verifikasi-revisi`}
                    />
                )}
            </div>

            <NextStepModal
                open={evalSavedModal}
                onClose={() => setEvalSavedModal(false)}
                badge="Evaluasi Seminar Proposal"
                title="Penilaian Berhasil Dikunci"
                description={`Penilaian Seminar Proposal untuk ${assignment.studentName} telah disimpan. Hasil evaluasi akan dirilis ke mahasiswa setelah seluruh penguji mengunci penilaian.`}
                primaryAction={{ label: 'Kembali ke Daftar Sempro', href: '/dosen/pengujian/seminar-proposal' }}
                secondaryLabel="Tetap di Halaman"
            />
        </DosenLayout>
    );
}
