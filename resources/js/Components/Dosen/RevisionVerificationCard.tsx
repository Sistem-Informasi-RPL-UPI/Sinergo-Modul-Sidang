import { router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Download,
    FileText,
    Lock,
    RotateCcw,
} from 'lucide-react';
import { useState } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import type { DosenRevisionSubmission, SharedPageProps } from '@/types';

interface RevisionVerificationCardProps {
    title: string;
    description: string;
    unlockTargetLabel: string;
    revision: DosenRevisionSubmission | null;
    downloadUrl: string;
    verifyUrl: string;
}

export default function RevisionVerificationCard({
    title,
    description,
    unlockTargetLabel,
    revision,
    downloadUrl,
    verifyUrl,
}: RevisionVerificationCardProps) {
    const { errors } = usePage<SharedPageProps & { errors?: Record<string, string> }>().props;
    const [feedback, setFeedback] = useState(
        revision?.lecturerFeedback ||
            `Perbaikan sesuai catatan dewan penguji telah diverifikasi dan disetujui untuk melanjutkan ke ${unlockTargetLabel}.`,
    );
    const [submitting, setSubmitting] = useState(false);

    const handleVerify = (decision: 'approved' | 'rejected') => {
        setSubmitting(true);
        router.post(
            verifyUrl,
            {
                decision,
                lecturer_feedback: feedback.trim(),
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const supervisorGateLocked = Boolean(revision?.supervisorGateLocked);
    const isOverallApproved = revision?.verificationStatus === 'approved';
    const isMyApproved = (revision?.myVerificationStatus ?? revision?.verificationStatus) === 'approved';
    const isRejected =
        revision?.verificationStatus === 'rejected' || revision?.myVerificationStatus === 'rejected';
    const examinerProgressText =
        typeof revision?.examinerApprovedCount === 'number' &&
        typeof revision?.examinerRequiredCount === 'number'
            ? ` (${revision.examinerApprovedCount}/${revision.examinerRequiredCount} Penguji)`
            : '';

    return (
        <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
            <div className="flex flex-col gap-2 border-b border-[#edf1fa] pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 className="font-display text-[17px] font-bold text-brand-navy">
                        {title}
                    </h2>
                    <p className="mt-0.5 text-[12px] text-[#6f7a91]">{description}</p>
                </div>

                <span
                    className={`inline-flex w-fit items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold ${
                        supervisorGateLocked
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : isOverallApproved
                              ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                              : isMyApproved
                                ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                : isRejected
                                  ? 'border-rose-200 bg-rose-50 text-rose-700'
                                  : 'border-amber-200 bg-amber-50 text-amber-800'
                    }`}
                >
                    {supervisorGateLocked ? (
                        <Lock className="h-3.5 w-3.5" />
                    ) : isOverallApproved || isMyApproved ? (
                        <CheckCircle2 className="h-3.5 w-3.5" />
                    ) : isRejected ? (
                        <RotateCcw className="h-3.5 w-3.5" />
                    ) : (
                        <Clock className="h-3.5 w-3.5" />
                    )}
                    <span>
                        {supervisorGateLocked
                            ? `Terkunci · Menunggu ACC Pembimbing (${revision?.supervisorApprovedCount ?? 0}/${revision?.supervisorRequiredCount ?? 2})`
                            : isOverallApproved
                              ? `Disetujui Semua Penguji · ${unlockTargetLabel} Terbuka`
                              : isMyApproved
                                ? `Anda Sudah ACC · Menunggu Penguji Lain${examinerProgressText}`
                                : isRejected
                                  ? 'Diminta Perbaikan Ulang'
                                  : revision
                                    ? `Menunggu Verifikasi Penguji${examinerProgressText}`
                                    : 'Menunggu Unggahan Mahasiswa'}
                    </span>
                </span>
            </div>

            {supervisorGateLocked && (
                <div className="mt-4 flex items-start gap-2.5 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3 text-[12px] text-amber-900">
                    <Lock className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                    <span>
                        Tahap verifikasi Dewan Penguji masih terkunci. Seluruh Dosen Pembimbing ({revision?.supervisorApprovedCount ?? 0}/{revision?.supervisorRequiredCount ?? 2}) harus menyetujui revisi terlebih dahulu sebelum Penguji dapat memberikan persetujuan.
                    </span>
                </div>
            )}

            {revision === null ? (
                <div className="mt-4 rounded-[14px] border border-dashed border-[#cddbf7] bg-[#f8faff] p-5 text-[12px] text-[#5c6a84]">
                    Mahasiswa belum mengunggah berkas perbaikan. Tombol verifikasi akan aktif setelah mahasiswa mengirimkan revisi melalui Portal Mahasiswa.
                </div>
            ) : (
                <div className="mt-4 space-y-4">
                    <div className="flex flex-col gap-3 rounded-[14px] border border-[#dce6fb] bg-brand-card-soft p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex min-w-0 items-start gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#dce9ff] text-brand-primary">
                                <FileText className="h-5 w-5" />
                            </div>
                            <div className="min-w-0">
                                <p className="break-words text-[13px] font-bold text-brand-navy">
                                    {revision.fileName}
                                </p>
                                <p className="text-[11px] text-[#6f7a91]">
                                    {revision.fileSize} · Diunggah {revision.uploadedAt}
                                </p>
                                <p className="mt-1.5 break-words text-[12px] text-[#354666]">
                                    <span className="font-semibold">Catatan Mahasiswa: </span>
                                    {revision.studentNote}
                                </p>
                            </div>
                        </div>

                        <a
                            href={downloadUrl}
                            className="inline-flex min-h-[38px] w-fit shrink-0 items-center gap-1.5 rounded-xl border border-[#cfdcf4] bg-white px-3.5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                        >
                            <Download className="h-4 w-4 text-brand-primary" />
                            <span>Unduh Berkas Revisi</span>
                        </a>
                    </div>

                    <label className="block">
                        <span className="text-[12px] font-bold text-brand-navy">
                            Catatan Verifikasi Penguji
                        </span>
                        <textarea
                            rows={2}
                            value={feedback}
                            onChange={(e) => setFeedback(e.target.value)}
                            disabled={isMyApproved || supervisorGateLocked}
                            className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white p-3 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                        />
                    </label>

                    {!isMyApproved && (
                        <>
                            <FormErrorBanner errors={errors} />
                            <div className="flex flex-wrap items-center justify-end gap-3">
                                <button
                                    type="button"
                                    disabled={submitting || supervisorGateLocked}
                                    onClick={() => handleVerify('rejected')}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border border-rose-200 bg-white px-4 py-2 text-[12px] font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <RotateCcw className="h-4 w-4" />
                                    <span>Minta Perbaikan Ulang</span>
                                </button>
                                <button
                                    type="button"
                                    disabled={submitting || supervisorGateLocked}
                                    onClick={() => handleVerify('approved')}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <CheckCircle2 className="h-4 w-4" />
                                    <span>{submitting ? 'Menyimpan...' : 'Setujui Revisi'}</span>
                                </button>
                            </div>
                        </>
                    )}
                </div>
            )}
        </section>
    );
}
