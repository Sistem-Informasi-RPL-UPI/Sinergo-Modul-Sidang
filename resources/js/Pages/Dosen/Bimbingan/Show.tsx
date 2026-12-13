import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    CheckCircle2,
    Clock,
    Download,
    FileText,
    Info,
    Lock,
    RotateCcw,
    Save,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import OfficialLetterBanner from '@/Components/Dosen/OfficialLetterBanner';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import DosenLayout from '@/Layouts/DosenLayout';
import { handleScoreKeyDown, sanitizeScoreInput } from '@/utils/scoreInput';
import type {
    DosenBimbinganSession,
    DosenBimbinganStudent,
    LecturerSummary,
    SharedPageProps,
} from '@/types';

interface BimbinganShowProps extends SharedPageProps {
    lecturer: LecturerSummary;
    student: DosenBimbinganStudent;
    errors?: Record<string, string>;
}

const SESSION_BADGES = {
    approved: {
        label: 'Disahkan',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    pending: {
        label: 'Menunggu Pengesahan',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    revision: {
        label: 'Perlu Revisi',
        className: 'border-rose-200 bg-rose-50 text-rose-700',
    },
} as const;

export default function Show({
    lecturer,
    student,
    flash,
    errors,
}: BimbinganShowProps) {
    const [sessionNotes, setSessionNotes] = useState<Record<number, string>>(() => {
        const initial: Record<number, string> = {};
        student.sessions.forEach((s) => {
            initial[s.sessionNumber] = s.lecturerNote;
        });
        return initial;
    });
    const [d04Open, setD04Open] = useState(false);
    const [revisionStageFilter, setRevisionStageFilter] = useState<'all' | 'kelayakan' | 'sidang-akhir'>('all');
    const rawStageRevisions =
        student.stageRevisions && student.stageRevisions.length > 0
            ? student.stageRevisions
            : student.kelayakanRevision
              ? [
                    {
                        stage: 'kelayakan' as const,
                        stageLabel: 'Sidang Kelayakan',
                        fileName: student.kelayakanRevision.fileName,
                        fileSize: student.kelayakanRevision.fileSize,
                        uploadedAt: student.kelayakanRevision.uploadedAt,
                        studentNote: student.kelayakanRevision.studentNote,
                        status: student.kelayakanRevision.status,
                        myStatus: student.kelayakanRevision.myStatus ?? student.kelayakanRevision.status,
                        approvedCount: student.kelayakanRevision.approvedCount,
                        totalRequired: student.kelayakanRevision.totalRequired,
                        supervisorFeedback: student.kelayakanRevision.supervisorFeedback,
                        reviewUrl: `/dosen/bimbingan/${student.nim}/revisi/kelayakan`,
                        downloadUrl: `/dosen/bimbingan/${student.nim}/revisi/kelayakan/unduh`,
                    },
                ]
              : [];
    const stageRevisionsList = rawStageRevisions.filter((rev) => rev.stage !== 'sempro');
    const filteredStageRevisions =
        revisionStageFilter === 'all'
            ? stageRevisionsList
            : stageRevisionsList.filter((rev) => rev.stage === revisionStageFilter);
    const [revisionFeedbacks, setRevisionFeedbacks] = useState<Record<string, string>>(() => {
        const init: Record<string, string> = {};
        stageRevisionsList.forEach((rev) => {
            init[rev.stage] =
                rev.supervisorFeedback ||
                'Perbaikan sesuai catatan dewan penguji telah diperiksa Pembimbing dan siap dikonfirmasikan ke Dewan Penguji.';
        });
        return init;
    });
    const [verifyingStage, setVerifyingStage] = useState<string | null>(null);
    const [reviewingSessionNumber, setReviewingSessionNumber] = useState<number | null>(null);
    const [approvingAll, setApprovingAll] = useState(false);
    const [d04SavedModal, setD04SavedModal] = useState(false);

    const handleStageRevisionDecision = (stageKey: string, reviewUrl: string, decision: 'approved' | 'rejected') => {
        setVerifyingStage(stageKey);
        router.post(
            reviewUrl,
            {
                decision,
                supervisor_feedback: (revisionFeedbacks[stageKey] ?? '').trim(),
            },
            {
                preserveScroll: true,
                onFinish: () => setVerifyingStage(null),
            },
        );
    };

    const d04Form = useForm({
        discipline_score: student.d04Evaluation ? String(student.d04Evaluation.disciplineScore) : '',
        methodology_score: student.d04Evaluation ? String(student.d04Evaluation.methodologyScore) : '',
        product_quality_score: student.d04Evaluation ? String(student.d04Evaluation.productQualityScore) : '',
        note: student.d04Evaluation?.note ?? '',
    });

    const isD04Unlocked = student.approvedCount >= student.requiredSessions;

    const previewD04Final = (
        Number(d04Form.data.discipline_score || 0) * 0.3 +
        Number(d04Form.data.methodology_score || 0) * 0.35 +
        Number(d04Form.data.product_quality_score || 0) * 0.35
    ).toFixed(2);
    const previewContribution = (Number(previewD04Final) * 0.4).toFixed(2);

    const handleSessionDecision = (
        session: DosenBimbinganSession,
        decision: 'approved' | 'revision',
    ) => {
        const noteText = (sessionNotes[session.sessionNumber] ?? session.lecturerNote).trim();
        setReviewingSessionNumber(session.sessionNumber);

        router.post(
            `/dosen/bimbingan/${student.nim}/sesi/${session.sessionNumber}`,
            {
                decision,
                lecturer_note: noteText,
            },
            {
                preserveScroll: true,
                onFinish: () => setReviewingSessionNumber(null),
            },
        );
    };

    const handleApproveAllSessions = () => {
        setApprovingAll(true);
        router.post(
            `/dosen/bimbingan/${student.nim}/sesi-sahkan-semua`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setApprovingAll(false),
            },
        );
    };

    const handleSubmitD04 = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        d04Form.post(`/dosen/bimbingan/${student.nim}/nilai-d04`, {
            preserveScroll: true,
            onSuccess: () => {
                setD04Open(false);
                setD04SavedModal(true);
            },
        });
    };

    return (
        <DosenLayout activeMenu="bimbingan" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title={`Logbook Bimbingan — ${student.studentName}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/dosen/bimbingan"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Daftar Bimbingan</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Bimbingan Saya
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Kelola pembimbingan pasca-Seminar Proposal hingga Sidang Akhir, verifikasi berkas naskah, dan pengesahan sesi logbook mahasiswa bimbingan Anda.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {/* Banner Kebijakan Pemisahan Logbook */}
                <div className="flex items-start gap-3 rounded-[16px] border border-[#cde0fc] bg-[#eef5ff] p-4 text-[12px] leading-relaxed text-[#2c446b]">
                    <Info className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                    <p>
                        <span className="font-bold text-brand-navy">Informasi: </span>
                        {student.coSupervisorInfo}
                    </p>
                </div>

                {/* Kartu Identitas Mahasiswa */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="rounded-md bg-brand-primary px-2.5 py-1 text-[11px] font-bold text-white">
                                    {student.supervisorRole}
                                </span>
                                <span className="text-[12px] font-bold text-brand-navy">
                                    · NIM {student.nim}
                                </span>
                            </div>
                            <h2 className="mt-2 font-display text-[22px] font-bold text-brand-navy">
                                {student.studentName}
                            </h2>
                            <p className="text-[12px] text-[#6f7a91]">{student.studyProgram}</p>
                        </div>

                        <div className="flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] font-medium text-[#5c6a84]">
                            <span className="inline-flex items-center gap-1.5">
                                <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                {student.skNumber}
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <Clock className="h-3.5 w-3.5 text-brand-primary" />
                                Tenggat Sidang: {student.defenseDeadline}
                            </span>
                        </div>
                    </div>

                    <div className="mt-4 rounded-[14px] border border-[#dce6fb] bg-brand-card-soft p-4">
                        <p className="text-[10px] font-bold uppercase tracking-[0.08em] text-[#5c6a84]">
                            JUDUL NASKAH SKRIPSI
                        </p>
                        <p className="mt-1 text-[14px] font-bold leading-snug text-brand-navy">
                            &ldquo;{student.thesisTitle}&rdquo;
                        </p>
                    </div>
                </section>

                <OfficialLetterBanner
                    letter={student.officialLetter}
                    titleLabel="SK Pembimbing Skripsi Resmi"
                />

                {/* Daftar Sesi Bimbingan */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.04)]">
                    <div className="flex flex-col gap-2 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div>
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Daftar Sesi Bimbingan
                            </h2>
                            <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                                Tinjau rangkuman materi mahasiswa, sesuaikan catatan bimbingan, lalu klik <span className="font-semibold text-brand-navy">Sahkan Sesi</span>.
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <span
                                className={`inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold ${
                                    student.approvedCount >= student.requiredSessions
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : 'border-amber-200 bg-amber-50 text-amber-800'
                                }`}
                            >
                                {student.approvedCount}/{student.requiredSessions} Sesi Disahkan
                            </span>
                            {student.pendingCount > 0 && (
                                <button
                                    type="button"
                                    disabled={approvingAll}
                                    onClick={handleApproveAllSessions}
                                    className="inline-flex min-h-[34px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-3.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    <span>
                                        {approvingAll
                                            ? 'Mengesahkan...'
                                            : `Sahkan Semua (${student.pendingCount})`}
                                    </span>
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[820px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="w-12 px-4 py-3.5 text-center">No</th>
                                    <th className="w-32 px-4 py-3.5">Tanggal</th>
                                    <th className="px-4 py-3.5">Materi Bimbingan (Mahasiswa)</th>
                                    <th className="w-[260px] px-4 py-3.5">Saran / Catatan Dosen</th>
                                    <th className="w-48 px-5 py-3.5 text-right">Status &amp; Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                {student.sessions.map((session) => {
                                    const badge = SESSION_BADGES[session.status];
                                    return (
                                        <tr key={session.sessionNumber} className="align-top hover:bg-[#f9fbff]">
                                            <td className="px-4 py-4 text-center font-bold text-brand-navy">
                                                {session.sessionNumber}
                                            </td>
                                            <td className="px-4 py-4 font-semibold text-[#14213d] whitespace-nowrap">
                                                {session.sessionDate}
                                            </td>
                                            <td className="px-4 py-4 leading-relaxed text-[#2c3c5c]">
                                                {session.studentMaterial}
                                            </td>
                                            <td className="px-4 py-4">
                                                {session.status === 'approved' ? (
                                                    <p className="italic leading-relaxed text-[#4f5d78]">
                                                        &ldquo;{session.lecturerNote}&rdquo;
                                                    </p>
                                                ) : (
                                                    <textarea
                                                        rows={2}
                                                        value={sessionNotes[session.sessionNumber] ?? ''}
                                                        onChange={(e) =>
                                                            setSessionNotes((prev) => ({
                                                                ...prev,
                                                                [session.sessionNumber]: e.target.value,
                                                            }))
                                                        }
                                                        aria-label={`Catatan sesi ${session.sessionNumber}`}
                                                        className="w-full rounded-lg border border-[#cad8f5] bg-white px-2.5 py-1.5 text-[11px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                                    />
                                                )}
                                            </td>
                                            <td className="px-5 py-4 text-right">
                                                <span
                                                    className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-semibold ${badge.className}`}
                                                >
                                                    {session.status === 'approved' ? (
                                                        <CheckCircle2 className="h-3 w-3" />
                                                    ) : (
                                                        <Clock className="h-3 w-3" />
                                                    )}
                                                    <span>{badge.label}</span>
                                                </span>

                                                {session.status !== 'approved' && (
                                                    <div className="mt-2 flex justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            disabled={reviewingSessionNumber === session.sessionNumber}
                                                            onClick={() => handleSessionDecision(session, 'revision')}
                                                            className="inline-flex min-h-[32px] items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-60"
                                                        >
                                                            <RotateCcw className="h-3 w-3" />
                                                            <span>Revisi</span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            disabled={reviewingSessionNumber === session.sessionNumber}
                                                            onClick={() => handleSessionDecision(session, 'approved')}
                                                            className="inline-flex min-h-[32px] items-center gap-1 rounded-lg bg-[#2b9b71] px-2.5 py-1 text-[10px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                                        >
                                                            <CheckCircle2 className="h-3 w-3" />
                                                            <span>
                                                                {reviewingSessionNumber === session.sessionNumber
                                                                    ? 'Menyimpan...'
                                                                    : 'Sahkan Sesi'}
                                                            </span>
                                                        </button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>

                {/* Kartu Bimbingan Download */}
                <section className="rounded-[18px] border border-[#dce6fb] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.03)]">
                    <p className="text-[13px] font-bold text-brand-navy">
                        Periksa Kartu Bimbingan
                    </p>
                    <div className="mt-3 flex flex-col gap-3 rounded-[14px] border border-dashed border-[#c7daf8] bg-brand-card-soft px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#dce9ff] text-brand-primary">
                                <FileText className="h-5 w-5" />
                            </div>
                            <div>
                                <p className="text-[13px] font-bold text-brand-navy">
                                    {student.guidanceCardFileName}
                                </p>
                                <p className="text-[11px] text-[#6f7a91]">
                                    {student.guidanceCardFileSize}
                                </p>
                            </div>
                        </div>

                        <a
                            href={`/dosen/bimbingan/${student.nim}/kartu-bimbingan`}
                            className="inline-flex min-h-[38px] w-fit items-center gap-1.5 rounded-xl border border-[#cfdcf4] bg-white px-3.5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                        >
                            <Download className="h-4 w-4 text-brand-primary" />
                            <span>Unduh Kartu</span>
                        </a>
                    </div>
                </section>

                {/* Penilaian Akhir Pembimbing */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Penilaian Akhir Pembimbing
                            </h2>
                            <p className="mt-1 text-[12px] leading-relaxed text-[#5c6a84]">
                                Penilaian bimbingan berkontribusi 40% pada penentuan nilai akhir Sidang Akhir Skripsi mahasiswa (digabung 60% rata-rata Dewan Penguji) dan dapat diisi setelah minimal {student.requiredSessions} sesi bimbingan disahkan.
                            </p>
                        </div>
                    </div>

                    <div className="mt-3 flex items-start gap-2.5 rounded-[14px] border border-[#cde0fc] bg-[#eef5ff] p-3.5 text-[12px] leading-relaxed text-[#2c446b]">
                        <Info className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                        <p>
                            <span className="font-bold text-brand-navy">Fungsi Penilaian: </span>
                            Nilai pembimbing wajib diisi agar <span className="font-semibold text-brand-navy">hasil kelulusan Sidang Akhir</span> mahasiswa dapat dihitung dan dibuka di Portal Mahasiswa. Selama nilai pembimbing belum masuk, hasil Sidang Akhir mahasiswa tetap ditahan meskipun Dewan Penguji telah selesai menilai.
                        </p>
                    </div>

                    <div className="mt-4 flex flex-wrap items-center gap-3">
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-[11px] font-semibold ${
                                isD04Unlocked
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-[#c8daf8] bg-[#f4f8ff] text-brand-navy'
                            }`}
                        >
                            {isD04Unlocked ? (
                                <CheckCircle2 className="h-3.5 w-3.5" />
                            ) : (
                                <Lock className="h-3.5 w-3.5" />
                            )}
                            <span>
                                Progres Sesi: {student.approvedCount}/{student.requiredSessions}{' '}
                                {isD04Unlocked
                                    ? '(Memenuhi Syarat Minimal 8 Sesi)'
                                    : '(Belum Memenuhi Syarat Minimal 8 Sesi)'}
                            </span>
                        </span>

                        {student.d04Evaluation && (
                            <span className="inline-flex items-center gap-1.5 rounded-lg border border-brand-primary/20 bg-[#eef3ff] px-3 py-1.5 text-[11px] font-bold text-brand-primary">
                                Nilai Pembimbing: {student.d04Evaluation.finalScore} (Kontribusi 40%: {student.d04Evaluation.weightedContribution})
                            </span>
                        )}
                    </div>

                    <div className="mt-4">
                        <button
                            type="button"
                            disabled={!isD04Unlocked}
                            onClick={() => setD04Open((prev) => !prev)}
                            className={`inline-flex min-h-[42px] items-center gap-2 rounded-[10px] px-4 py-2 text-[12px] font-semibold transition ${
                                isD04Unlocked
                                    ? 'border border-brand-primary bg-brand-primary text-white hover:bg-brand-sidebar'
                                    : 'cursor-not-allowed border border-[#cfdcf4] bg-slate-100 text-[#8b98b1]'
                            }`}
                        >
                            <FileText className="h-4 w-4" />
                            <span>
                                {student.d04Evaluation
                                    ? 'Lihat / Perbarui Form Nilai Pembimbing'
                                    : 'Buka Form Nilai Pembimbing'}
                            </span>
                        </button>
                    </div>

                    {/* Panel Form Nilai Pembimbing */}
                    {d04Open && isD04Unlocked && (
                        <form
                            onSubmit={handleSubmitD04}
                            className="mt-6 space-y-4 rounded-[16px] border border-[#cfe0fa] bg-[#f8faff] p-5"
                        >
                            <div className="flex items-center justify-between border-b border-[#e0eafc] pb-3">
                                <div>
                                    <h3 className="font-display text-[15px] font-bold text-brand-navy">
                                        Input Form Nilai Pembimbing
                                    </h3>
                                    <p className="text-[11px] text-[#6f7a91]">
                                        Rentang nilai setiap komponen 0–100.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setD04Open(false)}
                                    className="rounded-lg p-1.5 text-slate-500 hover:bg-white"
                                    aria-label="Tutup form nilai pembimbing"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                                <label className="block rounded-xl border border-[#dce6fb] bg-white p-3.5">
                                    <span className="text-[11px] font-bold text-brand-navy">
                                        1. Kedisiplinan &amp; Proses (30%)
                                    </span>
                                    <input
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        max={100}
                                        step="any"
                                        required
                                        placeholder="0 - 100"
                                        value={d04Form.data.discipline_score}
                                        onKeyDown={handleScoreKeyDown}
                                        onChange={(e) => {
                                            const next = sanitizeScoreInput(e.target.value);
                                            if (next !== null) {
                                                d04Form.setData('discipline_score', next);
                                            }
                                        }}
                                        className="mt-2 w-full rounded-lg border border-[#cfdcf4] px-3 py-2 text-[13px] font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                    />
                                </label>

                                <label className="block rounded-xl border border-[#dce6fb] bg-white p-3.5">
                                    <span className="text-[11px] font-bold text-brand-navy">
                                        2. Penguasaan Metodologi (35%)
                                    </span>
                                    <input
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        max={100}
                                        step="any"
                                        required
                                        placeholder="0 - 100"
                                        value={d04Form.data.methodology_score}
                                        onKeyDown={handleScoreKeyDown}
                                        onChange={(e) => {
                                            const next = sanitizeScoreInput(e.target.value);
                                            if (next !== null) {
                                                d04Form.setData('methodology_score', next);
                                            }
                                        }}
                                        className="mt-2 w-full rounded-lg border border-[#cfdcf4] px-3 py-2 text-[13px] font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                    />
                                </label>

                                <label className="block rounded-xl border border-[#dce6fb] bg-white p-3.5">
                                    <span className="text-[11px] font-bold text-brand-navy">
                                        3. Kualitas Naskah &amp; Produk (35%)
                                    </span>
                                    <input
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        max={100}
                                        step="any"
                                        required
                                        placeholder="0 - 100"
                                        value={d04Form.data.product_quality_score}
                                        onKeyDown={handleScoreKeyDown}
                                        onChange={(e) => {
                                            const next = sanitizeScoreInput(e.target.value);
                                            if (next !== null) {
                                                d04Form.setData('product_quality_score', next);
                                            }
                                        }}
                                        className="mt-2 w-full rounded-lg border border-[#cfdcf4] px-3 py-2 text-[13px] font-bold text-brand-navy placeholder:font-normal placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                    />
                                </label>
                            </div>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Catatan Evaluasi Pembimbing
                                </span>
                                <textarea
                                    rows={3}
                                    required
                                    placeholder="Tuliskan catatan evaluasi pembimbing berdasarkan progres 8 sesi bimbingan..."
                                    value={d04Form.data.note}
                                    onChange={(e) => d04Form.setData('note', e.target.value)}
                                    className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white p-3 text-[12px] text-brand-navy placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                />
                            </label>

                            <FormErrorBanner errors={d04Form.errors} />

                            <div className="flex flex-col gap-3 border-t border-[#e0eafc] pt-3 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-[12px] font-semibold text-brand-navy">
                                    Akumulasi Nilai Pembimbing:{' '}
                                    <span className="font-display text-[16px] font-bold text-brand-primary">
                                        {previewD04Final}
                                    </span>{' '}
                                    <span className="text-[#6f7a91]">
                                        (Kontribusi 40% Sidang Akhir: {previewContribution})
                                    </span>
                                </p>

                                <button
                                    type="submit"
                                    disabled={d04Form.processing}
                                    className="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <Save className="h-4 w-4" />
                                    <span>
                                        {d04Form.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Nilai Pembimbing'}
                                    </span>
                                </button>
                            </div>
                        </form>
                    )}
                </section>

                {/* Filter & Konfirmasi Revisi Sidang (Khusus Sidang Kelayakan & Sidang Akhir) */}
                {stageRevisionsList.length > 0 && (
                    <div className="space-y-4">
                        <div className="flex flex-col gap-3 rounded-[16px] border border-[#dce6fb] bg-white px-5 py-3.5 shadow-[0_6px_18px_rgba(11,42,76,0.03)] sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="font-display text-[15px] font-bold text-brand-navy">
                                    Konfirmasi Revisi Sidang Mahasiswa
                                </p>
                                <p className="text-[12px] text-[#6f7a91]">
                                    Saring daftar verifikasi berkas perbaikan berdasarkan tahap sidang.
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {[
                                    { key: 'all' as const, label: 'Semua Sidang', count: stageRevisionsList.length },
                                    {
                                        key: 'kelayakan' as const,
                                        label: 'Sidang Kelayakan',
                                        count: stageRevisionsList.filter((r) => r.stage === 'kelayakan').length,
                                    },
                                    {
                                        key: 'sidang-akhir' as const,
                                        label: 'Sidang Akhir',
                                        count: stageRevisionsList.filter((r) => r.stage === 'sidang-akhir').length,
                                    },
                                ].map((opt) => (
                                    <button
                                        key={opt.key}
                                        type="button"
                                        onClick={() => setRevisionStageFilter(opt.key)}
                                        className={`inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-[12px] font-semibold transition ${
                                            revisionStageFilter === opt.key
                                                ? 'border-brand-primary bg-brand-primary text-white shadow-2xs'
                                                : 'border-[#cfdcf4] bg-[#f8faff] text-brand-navy hover:border-brand-primary/50'
                                        }`}
                                    >
                                        <span>{opt.label}</span>
                                        <span
                                            className={`rounded-full px-1.5 py-0.5 text-[10px] font-bold ${
                                                revisionStageFilter === opt.key
                                                    ? 'bg-white/20 text-white'
                                                    : 'bg-[#e3ecfc] text-brand-primary'
                                            }`}
                                        >
                                            {opt.count}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </div>

                        {filteredStageRevisions.length === 0 ? (
                            <div className="rounded-[16px] border border-dashed border-[#cfdcf4] bg-white p-6 text-center text-[13px] text-[#6f7a91]">
                                Belum ada pengajuan revisi pada tahap yang dipilih.
                            </div>
                        ) : (
                            filteredStageRevisions.map((rev) => {
                    const isAllSupApproved = rev.status === 'approved';
                    const isMySupApproved = (rev.myStatus ?? rev.status) === 'approved';
                    const isSupRejected = rev.status === 'rejected' || rev.myStatus === 'rejected';
                    const progressText =
                        typeof rev.approvedCount === 'number' && typeof rev.totalRequired === 'number'
                            ? ` (${rev.approvedCount}/${rev.totalRequired} Pembimbing)`
                            : '';

                    return (
                        <section
                            key={rev.stage}
                            className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6"
                        >
                            <div className="flex flex-col gap-2 border-b border-[#edf1fa] pb-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                        Konfirmasi Revisi {rev.stageLabel} (Paraf Pembimbing)
                                    </h2>
                                    <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                                        Seluruh Dosen Pembimbing wajib menyetujui perbaikan {rev.stageLabel} sebelum tahap verifikasi Dewan Penguji dibuka.
                                    </p>
                                </div>
                                <span
                                    className={`inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold ${
                                        isAllSupApproved
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                            : isMySupApproved
                                              ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                              : isSupRejected
                                                ? 'border-rose-200 bg-rose-50 text-rose-700'
                                                : 'border-amber-200 bg-amber-50 text-amber-800'
                                    }`}
                                >
                                    {isAllSupApproved || isMySupApproved ? (
                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                    ) : isSupRejected ? (
                                        <RotateCcw className="h-3.5 w-3.5" />
                                    ) : (
                                        <Clock className="h-3.5 w-3.5" />
                                    )}
                                    <span>
                                        {isAllSupApproved
                                            ? 'Disetujui Semua Pembimbing · Lanjut ke Penguji'
                                            : isMySupApproved
                                              ? `Anda Sudah ACC · Menunggu Pembimbing Lain${progressText}`
                                              : isSupRejected
                                                ? 'Diminta Perbaikan Ulang'
                                                : `Menunggu Paraf Pembimbing${progressText}`}
                                    </span>
                                </span>
                            </div>

                            <div className="mt-4 space-y-4">
                                <div className="flex flex-col gap-3 rounded-[14px] border border-[#dce6fb] bg-brand-card-soft p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex min-w-0 items-start gap-3">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#dce9ff] text-brand-primary">
                                            <FileText className="h-5 w-5" />
                                        </div>
                                        <div className="min-w-0">
                                            <p className="break-words text-[13px] font-bold text-brand-navy">
                                                {rev.fileName}
                                            </p>
                                            <p className="text-[11px] text-[#6f7a91]">
                                                {rev.fileSize} · Diunggah {rev.uploadedAt}
                                            </p>
                                            <p className="mt-1.5 break-words text-[12px] text-[#354666]">
                                                <span className="font-semibold">Catatan Mahasiswa: </span>
                                                {rev.studentNote}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        <a
                                            href={`/dosen/bimbingan/${student.nim}/form-catatan/${rev.stage}`}
                                            className="inline-flex min-h-[38px] w-fit shrink-0 items-center gap-1.5 rounded-xl border border-[#cfdcf4] bg-[#f4f8ff] px-3.5 py-2 text-[12px] font-semibold text-brand-primary transition hover:bg-[#e5efff]"
                                        >
                                            <Download className="h-4 w-4 text-brand-primary" />
                                            <span>Unduh Form Catatan Perbaikan (.docx)</span>
                                        </a>
                                        <a
                                            href={rev.downloadUrl}
                                            className="inline-flex min-h-[38px] w-fit shrink-0 items-center gap-1.5 rounded-xl border border-[#cfdcf4] bg-white px-3.5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                                        >
                                            <Download className="h-4 w-4 text-brand-primary" />
                                            <span>Unduh Berkas Revisi</span>
                                        </a>
                                    </div>
                                </div>

                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        Catatan Pembimbing
                                    </span>
                                    <textarea
                                        rows={2}
                                        value={revisionFeedbacks[rev.stage] ?? ''}
                                        onChange={(e) =>
                                            setRevisionFeedbacks((prev) => ({
                                                ...prev,
                                                [rev.stage]: e.target.value,
                                            }))
                                        }
                                        disabled={isMySupApproved}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white p-3 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                    />
                                </label>

                                {!isMySupApproved && (
                                    <div className="flex flex-wrap items-center justify-end gap-3">
                                        <button
                                            type="button"
                                            disabled={verifyingStage === rev.stage}
                                            onClick={() =>
                                                handleStageRevisionDecision(rev.stage, rev.reviewUrl, 'rejected')
                                            }
                                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border border-rose-200 bg-white px-4 py-2 text-[12px] font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-60"
                                        >
                                            <RotateCcw className="h-4 w-4" />
                                            <span>Minta Perbaikan Ulang</span>
                                        </button>
                                        <button
                                            type="button"
                                            disabled={verifyingStage === rev.stage}
                                            onClick={() =>
                                                handleStageRevisionDecision(rev.stage, rev.reviewUrl, 'approved')
                                            }
                                            className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                        >
                                            <CheckCircle2 className="h-4 w-4" />
                                            <span>Setujui Revisi (Paraf Pembimbing)</span>
                                        </button>
                                    </div>
                                )}
                            </div>
                        </section>
                    );
                })
                )}
                </div>
                )}
            </div>

            <NextStepModal
                open={d04SavedModal}
                onClose={() => setD04SavedModal(false)}
                badge="Bimbingan · Nilai D-04"
                title="Nilai Pembimbing (D-04) Tersimpan"
                description={`Nilai bimbingan untuk ${student.studentName} telah berhasil dikunci (bobot 40% terintegrasi dengan nilai akhir Sidang Akhir saat seluruh penguji mengunci penilaian).`}
                primaryAction={{ label: 'Kembali ke Daftar Bimbingan', href: '/dosen/bimbingan' }}
                secondaryLabel="Tetap di Halaman"
            />
        </DosenLayout>
    );
}
