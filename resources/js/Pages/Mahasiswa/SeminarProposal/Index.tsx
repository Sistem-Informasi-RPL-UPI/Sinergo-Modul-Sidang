import { Head, Link, useForm } from '@inertiajs/react';
import { AlertCircle, Calendar, CheckCircle2, Clock, MapPin, RotateCcw, Users } from 'lucide-react';
import { useEffect, useState, type ChangeEvent, type FormEvent } from 'react';
import DraftRestoredBanner from '@/Components/DraftRestoredBanner';
import FormErrorBanner from '@/Components/FormErrorBanner';
import LegacyArchiveBanner from '@/Components/LegacyArchiveBanner';
import NextStepModal from '@/Components/NextStepModal';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import { clearDraft, loadDraft, saveDraft } from '@/utils/draftUploadStore';
import type {
    LegacyArchiveInfo,
    ResumeProgressSummary,
    SemproRegistrationData,
    SemproRevisionData,
    SemproStatusData,
    SharedPageProps,
    StudentSummary,
} from '@/types';

interface SeminarProposalProps extends SharedPageProps {
    student: StudentSummary;
    resumeProgress: ResumeProgressSummary;
    thesisTracks: string[];
    registration: SemproRegistrationData | null;
    revisionSubmission: SemproRevisionData | null;
    statusData: SemproStatusData;
    initialView: 'form' | 'status';
    fastTrackUnlocked?: boolean;
    legacyArchive?: LegacyArchiveInfo | null;
}

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function SeminarProposalIndex({
    student,
    resumeProgress,
    thesisTracks,
    registration,
    revisionSubmission,
    statusData,
    initialView,
    fastTrackUnlocked = false,
    legacyArchive,
    flash,
}: SeminarProposalProps) {
    const [activeView, setActiveView] = useState<'form' | 'status'>(initialView);
    const [draftRestored, setDraftRestored] = useState(false);
    const [showRevisionForm, setShowRevisionForm] = useState(!revisionSubmission);
    const draftKey = `sinergo_draft_sempro_${student.nim}`;

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        title: string;
        thesis_track: string;
        proposal_file: File | null;
        turnitin_file: File | null;
        sias_screenshot: File | null;
    }>({
        title: registration?.title ?? '',
        thesis_track: registration?.thesisTrack ?? thesisTracks[0] ?? 'Jalur Skripsi',
        proposal_file: null,
        turnitin_file: null,
        sias_screenshot: null,
    });

    const revisionForm = useForm<{
        revision_file: File | null;
    }>({
        revision_file: null,
    });

    useEffect(() => {
        if (activeView !== 'form') return;
        let cancelled = false;
        loadDraft(draftKey).then((saved) => {
            if (cancelled || !saved) return;
            const restoredTitle = typeof saved.textFields.title === 'string' ? saved.textFields.title : '';
            const restoredTrack =
                typeof saved.textFields.thesis_track === 'string' ? saved.textFields.thesis_track : '';
            const hasSavedData =
                restoredTitle !== '' ||
                restoredTrack !== '' ||
                Object.values(saved.files).some((f) => f instanceof File);
            if (!hasSavedData) return;

            setData((prev) => ({
                ...prev,
                title: restoredTitle || prev.title,
                thesis_track: restoredTrack || prev.thesis_track,
                proposal_file: saved.files.proposal_file ?? prev.proposal_file,
                turnitin_file: saved.files.turnitin_file ?? prev.turnitin_file,
                sias_screenshot: saved.files.sias_screenshot ?? prev.sias_screenshot,
            }));
            setDraftRestored(true);
        });
        return () => {
            cancelled = true;
        };
    }, [activeView, draftKey]);

    const persistDraft = (next: typeof data) => {
        void saveDraft(draftKey, {
            textFields: {
                title: next.title,
                thesis_track: next.thesis_track,
            },
            files: {
                proposal_file: next.proposal_file,
                turnitin_file: next.turnitin_file,
                sias_screenshot: next.sias_screenshot,
            },
            updatedAt: Date.now(),
        });
    };

    const handleDiscardDraft = () => {
        void clearDraft(draftKey);
        setDraftRestored(false);
        setData({
            title: registration?.title ?? '',
            thesis_track: registration?.thesisTrack ?? thesisTracks[0] ?? 'Jalur Skripsi',
            proposal_file: null,
            turnitin_file: null,
            sias_screenshot: null,
        });
    };

    const handleFilePick = (
        field: 'proposal_file' | 'turnitin_file' | 'sias_screenshot',
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        clearErrors(field);
        const file = event.target.files?.[0] ?? null;
        const next = { ...data, [field]: file };
        setData(field, file);
        persistDraft(next);
    };

    const [nextStepInfo, setNextStepInfo] = useState<{
        badge: string;
        title: string;
        description: string;
    } | null>(null);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/seminar-proposal', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                void clearDraft(draftKey);
                setDraftRestored(false);
                setActiveView('status');
                setNextStepInfo({
                    badge: 'Seminar Proposal',
                    title: 'Pendaftaran Berhasil Dikirim',
                    description:
                        'Berkas pendaftaran Seminar Proposal telah diterima. Tahap berikutnya menunggu verifikasi kelengkapan berkas, plotting Dewan Penguji, dan penjadwalan oleh Kaprodi.',
                });
            },
        });
    };

    const handleRevisionSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        revisionForm.post('/mahasiswa/seminar-proposal/perbaikan', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                revisionForm.reset('revision_file');
                setShowRevisionForm(false);
                setNextStepInfo({
                    badge: 'Perbaikan Seminar Proposal',
                    title: 'Berkas Perbaikan Terkirim',
                    description:
                        'Berkas perbaikan proposal berhasil diunggah. Menunggu ACC dari seluruh Dewan Penguji sebelum Kaprodi menetapkan Dosen Pembimbing.',
                });
            },
        });
    };

    const canSubmitSempro = resumeProgress.isRequirementMet || fastTrackUnlocked;
    const isFastTrackBypassed = Boolean(legacyArchive?.isBypassed);
    const isEvaluated = statusData.isEvaluated ?? true;
    const isFailed = statusData.isFailed ?? !statusData.isPassed;
    const requiresRevision = statusData.requiresRevision ?? (!isFailed && isEvaluated);

    return (
        <MahasiswaLayout activeMenu="pendaftaran" student={student} canvasClassName="bg-brand-canvas">
            <Head title="Seminar Proposal" />

            <div className="space-y-7">
                {/* Breadcrumb & Page Header */}
                <div className="space-y-5 border-b border-brand-sky pb-6 pt-2">
                    <Link
                        href="/mahasiswa/beranda"
                        className="inline-flex items-center gap-1.5 text-[15px] font-medium text-brand-primary transition hover:underline"
                    >
                        <img
                            src="/images/figma/icons/arrow-left.svg"
                            alt=""
                            className="shrink-0"
                        />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                            Seminar Proposal
                        </h1>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                <FormErrorBanner errors={{ ...errors, ...revisionForm.errors }} />

                <LegacyArchiveBanner archive={legacyArchive} />

                {/* Shared Top Cards: Data Mahasiswa + Syarat Pendaftaran */}
                <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <section
                        className={`min-w-0 rounded-[12px] border border-brand-sky bg-[#f2f7ff] px-5 py-5 sm:px-6 ${
                            isFastTrackBypassed ? 'xl:col-span-12' : 'xl:col-span-7'
                        }`}
                    >
                        <h2 className="font-display text-[20px] font-semibold leading-snug text-brand-primary">
                            Data Mahasiswa
                        </h2>

                        <dl className="mt-4 grid grid-cols-1 gap-y-2.5 text-[14px] text-brand-navy sm:grid-cols-[135px_1fr] sm:text-[15px]">
                            <dt className="font-medium text-[#5c6a84] sm:text-brand-navy">NIM</dt>
                            <dd className="min-w-0 break-words font-medium">: {student.nim}</dd>

                            <dt className="font-medium text-[#5c6a84] sm:text-brand-navy">Nama</dt>
                            <dd className="min-w-0 break-words font-medium">: {student.name}</dd>

                            <dt className="font-medium text-[#5c6a84] sm:text-brand-navy">Fakultas</dt>
                            <dd className="min-w-0 break-words font-medium">: {student.faculty}</dd>

                            <dt className="font-medium text-[#5c6a84] sm:text-brand-navy">Program Studi</dt>
                            <dd className="min-w-0 break-words font-medium">: {student.studyProgram}</dd>
                        </dl>
                    </section>

                    {!isFastTrackBypassed && (
                        <section className="min-w-0 rounded-[12px] border border-brand-sky-border bg-brand-card px-5 py-5 shadow-2xs sm:px-6 xl:col-span-5">
                            <h2 className="font-display text-[20px] font-medium leading-snug text-brand-primary">
                                Syarat Pendaftaran
                            </h2>

                            <ul className="mt-4 space-y-3 text-[14px] text-brand-navy sm:text-[15px]">
                                <li className="flex items-center gap-2.5">
                                    <img
                                        src="/images/figma/icons/check-circle-green.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                    <span>Periode Pendaftaran dibuka</span>
                                </li>
                                <li className="flex items-center gap-2.5">
                                    <img
                                        src="/images/figma/icons/check-circle-green.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                    <span>Syarat Akademik Terpenuhi: 124 SKS</span>
                                </li>
                                <li className="flex items-center gap-2.5">
                                    {canSubmitSempro ? (
                                        <img
                                            src="/images/figma/icons/check-circle-green.svg"
                                            alt=""
                                            className="shrink-0"
                                        />
                                    ) : (
                                        <AlertCircle className="h-[17px] w-[17px] shrink-0 text-amber-600" />
                                    )}
                                    <span>
                                        {canSubmitSempro
                                            ? 'Resume Terpenuhi'
                                            : `Resume Belum Terpenuhi (${resumeProgress.approvedCount}/${resumeProgress.requiredCount})`}
                                    </span>
                                </li>
                            </ul>
                        </section>
                    )}
                </div>

                {isFastTrackBypassed ? null : activeView === 'form' ? (
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <DraftRestoredBanner visible={draftRestored} onDiscard={handleDiscardDraft} />

                        <p className="text-[15px] text-brand-navy">
                            Lengkapi pengisian berkas dibawah ini untuk mendaftar sidang seminar proposal!
                        </p>

                        {/* Data Pendaftaran */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Data Pendaftaran
                            </h2>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="sempro-title"
                                    className="block text-[15px] font-medium text-brand-navy"
                                >
                                    Judul Proposal <span className="text-brand-primary">*</span>
                                </label>
                                <textarea
                                    id="sempro-title"
                                    rows={3}
                                    value={data.title}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        const next = { ...data, title: val };
                                        setData('title', val);
                                        persistDraft(next);
                                    }}
                                    placeholder="Masukkan rancangan judul proposal tugas akhir..."
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-4 py-3 text-[15px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                />
                                <p className="text-[13px] text-brand-navy/80">
                                    Gunakan huruf kapital pada awal setiap kata utama.
                                </p>
                                {errors.title && (
                                    <p className="text-[13px] font-medium text-rose-600">{errors.title}</p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="sempro-track"
                                    className="block text-[15px] font-medium text-brand-navy"
                                >
                                    Jalur Tugas Akhir yang Dipilih <span className="text-brand-primary">*</span>
                                </label>
                                <select
                                    id="sempro-track"
                                    value={data.thesis_track}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        const next = { ...data, thesis_track: val };
                                        setData('thesis_track', val);
                                        persistDraft(next);
                                    }}
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-4 py-3.5 text-[15px] text-brand-navy focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                >
                                    {thesisTracks.map((track) => (
                                        <option key={track} value={track}>
                                            {track}
                                        </option>
                                    ))}
                                </select>
                                {errors.thesis_track && (
                                    <p className="text-[13px] font-medium text-rose-600">
                                        {errors.thesis_track}
                                    </p>
                                )}
                            </div>
                        </section>

                        {/* Berkas Pendaftaran */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Berkas Pendaftaran
                            </h2>

                            <div className="space-y-5">
                                <FileUploadRow
                                    id="proposal-file"
                                    label="Softfile Proposal Tugas Akhir (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.proposal_file}
                                    existingName={registration?.proposalFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.proposalFileSize} · Dokumen PDF siap diverifikasi`
                                            : 'Format PDF, maksimal 15 MB'
                                    }
                                    error={errors.proposal_file}
                                    onChange={(e) => handleFilePick('proposal_file', e)}
                                />

                                <FileUploadRow
                                    id="turnitin-file"
                                    label="Turn It In File Proposal (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.turnitin_file}
                                    existingName={registration?.turnitinFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.turnitinFileSize} · Tingkat kesamaan kurang dari 35%`
                                            : 'Format PDF, maksimal 10 MB (tingkat kesamaan < 35%)'
                                    }
                                    error={errors.turnitin_file}
                                    onChange={(e) => handleFilePick('turnitin_file', e)}
                                />

                                <FileUploadRow
                                    id="sias-screenshot"
                                    label="Screenshot Upload pada SIAS (JPG, PNG, JPEG, atau PDF)"
                                    required
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.sias_screenshot}
                                    existingName={registration?.siasFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.siasFileSize} · Screenshot upload SIAS`
                                            : 'Format JPG, PNG, JPEG, atau PDF, maksimal 5 MB'
                                    }
                                    error={errors.sias_screenshot}
                                    onChange={(e) => handleFilePick('sias_screenshot', e)}
                                />
                            </div>
                        </section>

                        {/* Bukti Sidang Akhir */}
                        <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Bukti Sidang Akhir
                            </h2>

                            <div className="flex flex-col gap-3 rounded-[8px] border border-brand-sky bg-[#f2f7ff] p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-start gap-3">
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-brand-sky">
                                        <img
                                            src="/images/figma/icons/verified-badge.svg"
                                            alt=""
                                            className="shrink-0"
                                        />
                                    </div>
                                    <div>
                                        <p className="text-[15px] font-medium text-brand-navy">
                                            Verifikasi Kehadiran Sidang
                                        </p>
                                        <p className="text-[13px] text-brand-navy/90">
                                            Resume sah {resumeProgress.approvedCount} dari {resumeProgress.requiredCount} telah tersinkronisasi otomatis dari basis data kehadiran.
                                        </p>
                                    </div>
                                </div>

                                {canSubmitSempro ? (
                                    <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-[4px] bg-[#1bb354] px-4 py-1 text-[13px] font-medium text-[#f2f7ff] sm:self-center">
                                        <img
                                            src="/images/figma/icons/check-white.svg"
                                            alt=""
                                            className="shrink-0"
                                        />
                                        <span>Selesai</span>
                                    </span>
                                ) : (
                                    <Link
                                        href="/mahasiswa/jadwal-sidang"
                                        className="inline-flex shrink-0 items-center self-start rounded-[6px] bg-amber-500 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-600 sm:self-center"
                                    >
                                        Lengkapi Resume →
                                    </Link>
                                )}
                            </div>

                            {((errors as Record<string, string | undefined>).resume) && (
                                <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[13px] font-medium text-rose-700">
                                    {(errors as Record<string, string | undefined>).resume}
                                </p>
                            )}
                        </section>

                        {progress && (
                            <div className="space-y-1">
                                <div className="h-2 w-full overflow-hidden rounded-full bg-white">
                                    <div
                                        className="h-full bg-[#1bb354] transition-all"
                                        style={{ width: `${progress.percentage ?? 0}%` }}
                                    />
                                </div>
                                <p className="text-right text-[12px] font-medium text-[#454555]">
                                    Mengunggah berkas pendaftaran {progress.percentage ?? 0}%
                                </p>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center justify-end gap-3 pt-1">
                            <Link
                                href="/mahasiswa/beranda"
                                className="inline-flex h-[48px] items-center justify-center rounded-[8px] border border-[#c9d3e6] bg-white px-8 text-[15px] font-medium text-[#7d8590] transition hover:bg-slate-50"
                            >
                                Batal
                            </Link>
                            <button
                                type="submit"
                                disabled={processing || !canSubmitSempro}
                                className="inline-flex h-[48px] items-center justify-center rounded-[8px] bg-[#1bb354] px-8 text-[15px] font-medium text-[#f2f7ff] transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {processing ? 'Mengirim...' : 'Kirim Pendaftaran'}
                            </button>
                        </div>
                    </form>
                ) : (
                    <div className="space-y-6">
                        <div>
                            <p className="text-[15px] text-brand-navy">
                                Pantau tahapan status seminar proposalmu disini!
                            </p>
                        </div>

                        {/* Stepper 5 Tahap */}
                        <section className="rounded-[12px] border border-brand-sky bg-white p-5 sm:p-6">
                            <div className="grid grid-cols-1 gap-4 xl:grid-cols-5">
                                {statusData.steps.map((step, idx) => (
                                    <div
                                        key={step.number}
                                        className="relative flex flex-row items-center gap-3 xl:flex-col xl:text-center"
                                    >
                                        {idx < statusData.steps.length - 1 && (
                                            <div
                                                className={`hidden h-[2px] xl:block xl:absolute xl:left-[calc(50%+24px)] xl:right-[calc(-50%+24px)] xl:top-[20px] ${
                                                    step.completed ? 'bg-[#1bb354]' : 'bg-slate-200'
                                                }`}
                                                aria-hidden="true"
                                            />
                                        )}

                                        <div
                                            className={`relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${
                                                step.completed
                                                    ? 'bg-[#1bb354] text-white'
                                                    : 'bg-slate-200 text-slate-600'
                                            }`}
                                        >
                                            {step.completed ? (
                                                <img
                                                    src="/images/figma/icons/check-white.svg"
                                                    alt=""
                                                    className="shrink-0"
                                                />
                                            ) : (
                                                <span className="text-[13px] font-semibold">
                                                    {step.number}
                                                </span>
                                            )}
                                        </div>

                                        <div>
                                            <p className="text-[13px] font-medium text-brand-navy">
                                                {step.number}. {step.label}
                                            </p>
                                            <p className="text-[12px] text-brand-navy/80">
                                                {step.statusLabel}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>

                        {/* Banner Unggah Ulang jika pendaftaran dikembalikan Kaprodi */}
                        {statusData.registrationStatus === 'revision_needed' && (
                            <section className="flex flex-col gap-3 rounded-[12px] border border-rose-200 bg-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-start gap-2.5 text-[13px] text-rose-900">
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                                    <span>
                                        Berkas pendaftaran dikembalikan oleh Kaprodi untuk dilengkapi. Silakan perbaiki dan unggah ulang berkas Anda.
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setActiveView('form')}
                                    className="inline-flex shrink-0 items-center justify-center gap-1.5 self-start rounded-[8px] bg-rose-600 px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-rose-700 sm:self-center"
                                >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                    <span>Unggah Ulang Berkas Pendaftaran</span>
                                </button>
                            </section>
                        )}

                        {/* Jadwal Desk Evaluation & Dewan Penguji */}
                        {(statusData.schedule || (statusData.assignedExaminers && statusData.assignedExaminers.length > 0)) && (
                            <section className="space-y-4 rounded-[12px] border border-brand-sky bg-white p-5 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1fa] pb-3">
                                    <h2 className="font-display text-[18px] font-semibold text-brand-primary sm:text-[20px]">
                                        Jadwal Desk Evaluation &amp; Dewan Penguji
                                    </h2>
                                    <span className="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-0.5 text-[11px] font-semibold text-sky-800">
                                        {statusData.schedule && statusData.schedule.timeSlot !== '-'
                                            ? 'Terjadwal'
                                            : 'Menunggu Penjadwalan'}
                                    </span>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div className="flex items-start gap-2.5 rounded-[10px] border border-[#e3ecfc] bg-[#f7faff] p-3.5">
                                        <Calendar className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                        <div>
                                            <p className="text-[11px] font-medium text-[#6f7a91]">Tanggal</p>
                                            <p className="mt-0.5 text-[13px] font-semibold text-brand-navy">
                                                {statusData.schedule?.dateLabel ?? 'Menunggu Penjadwalan Kaprodi'}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-2.5 rounded-[10px] border border-[#e3ecfc] bg-[#f7faff] p-3.5">
                                        <Clock className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                        <div>
                                            <p className="text-[11px] font-medium text-[#6f7a91]">Waktu</p>
                                            <p className="mt-0.5 text-[13px] font-semibold text-brand-navy">
                                                {statusData.schedule?.timeSlot && statusData.schedule.timeSlot !== '-'
                                                    ? statusData.schedule.timeSlot
                                                    : 'Belum ditentukan'}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex items-start gap-2.5 rounded-[10px] border border-[#e3ecfc] bg-[#f7faff] p-3.5">
                                        <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                        <div>
                                            <p className="text-[11px] font-medium text-[#6f7a91]">Ruang / Mode</p>
                                            <p className="mt-0.5 text-[13px] font-semibold text-brand-navy">
                                                {statusData.schedule?.roomName && statusData.schedule.roomName !== '-'
                                                    ? statusData.schedule.roomName
                                                    : 'Belum ditentukan'}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {statusData.assignedExaminers && statusData.assignedExaminers.length > 0 && (
                                    <div className="rounded-[10px] border border-[#e3ecfc] bg-[#f7faff] p-3.5">
                                        <p className="flex items-center gap-1.5 text-[12px] font-semibold text-brand-navy">
                                            <Users className="h-4 w-4 text-brand-primary" />
                                            <span>Dewan Penguji yang Ditugaskan</span>
                                        </p>
                                        <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                            {statusData.assignedExaminers.map((ex) => (
                                                <div
                                                    key={ex.order}
                                                    className="rounded-lg border border-brand-sky bg-white px-3 py-2 text-[13px] text-brand-navy"
                                                >
                                                    <span className="font-semibold text-brand-primary">
                                                        Penguji {ex.order}:
                                                    </span>{' '}
                                                    {ex.name}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </section>
                        )}

                        {/* Hasil Desk Evaluation Full-Width */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                    Hasil Desk Evaluation
                                </h2>
                                <img
                                    src="/images/figma/icons/info.svg"
                                    alt=""
                                    className="h-4 w-4 shrink-0"
                                />
                            </div>

                            {!isEvaluated ? (
                                <div className="rounded-[10px] border border-brand-sky bg-white p-4">
                                    <p className="text-[13px] font-medium text-[#5c6a84]">
                                        Status Evaluasi
                                    </p>
                                    <p className="mt-1 text-[15px] font-semibold text-brand-primary">
                                        {statusData.resultLabel}
                                    </p>
                                    <p className="mt-1.5 text-[13px] text-[#5c6a84]">
                                        Nilai akhir, kesimpulan, catatan penguji, serta berkas tindak lanjut akan ditampilkan setelah seluruh Dewan Penguji menyelesaikan penilaian.
                                    </p>
                                </div>
                            ) : (
                                <>
                                    <div className="flex flex-col gap-4 rounded-[10px] border border-brand-sky bg-[#f7f9ff] p-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <p className="text-[13px] font-medium text-brand-navy">
                                                Skor akhir
                                            </p>
                                            <p className="mt-0.5 text-[28px] font-semibold leading-tight text-brand-navy">
                                                {statusData.averageScore}
                                            </p>
                                        </div>

                                        <div className="space-y-1.5 sm:text-right">
                                            <p className="text-[13px] font-medium text-brand-navy">
                                                Kesimpulan
                                            </p>
                                            <span
                                                className={`inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-[13px] font-medium text-white ${
                                                    isFailed
                                                        ? 'bg-[#b3261e]'
                                                        : requiresRevision
                                                          ? 'bg-amber-600'
                                                          : 'bg-[#1bb354]'
                                                }`}
                                            >
                                                {!isFailed ? (
                                                    <img
                                                        src="/images/figma/icons/check-white.svg"
                                                        alt=""
                                                        className="h-3.5 w-3.5 shrink-0"
                                                    />
                                                ) : (
                                                    <AlertCircle className="h-3.5 w-3.5 shrink-0" />
                                                )}
                                                <span>{statusData.resultLabel}</span>
                                            </span>
                                        </div>
                                    </div>

                                    {statusData.examiners.length > 0 && (
                                        <div className="space-y-3">
                                            <h3 className="font-display text-[20px] font-medium text-brand-primary">
                                                Catatan Penguji
                                            </h3>

                                            <div className="space-y-3">
                                                {statusData.examiners.map((examiner) => (
                                                    <div
                                                        key={examiner.order}
                                                        className="rounded-[10px] border border-brand-sky bg-white/80 p-4"
                                                    >
                                                        <p className="border-b border-brand-sky/70 pb-2 text-[15px] font-medium text-brand-navy">
                                                            {examiner.name}
                                                        </p>
                                                        <ol className="mt-2.5 list-decimal space-y-1.5 pl-4 text-[13px] leading-[1.5] text-brand-navy">
                                                            {examiner.notes.map((note, idx) => (
                                                                <li key={idx}>{note}</li>
                                                            ))}
                                                        </ol>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </>
                            )}
                        </section>

                        {/* Informasi Status Plotting Dosen Pembimbing setelah Sempro Disetujui */}
                        {statusData.registrationStatus === 'completed' && (
                            statusData.hasSupervisors ? (
                                <section className="rounded-[12px] border border-emerald-200 bg-emerald-50 p-5 text-[13px] text-emerald-950 shadow-2xs">
                                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="space-y-1.5">
                                            <div className="flex items-center gap-2">
                                                <CheckCircle2 className="h-5 w-5 shrink-0 text-emerald-600" />
                                                <h2 className="font-display text-[17px] font-bold text-emerald-950">
                                                    Dosen Pembimbing Telah Ditentukan
                                                </h2>
                                            </div>
                                            <p className="text-emerald-900">
                                                Kaprodi telah menetapkan Dosen Pembimbing Tugas Akhir Anda{statusData.supervisorSkNumber ? ` (${statusData.supervisorSkNumber})` : ''}. Anda sudah dapat memulai sesi bimbingan.
                                            </p>
                                            {statusData.supervisors && statusData.supervisors.length > 0 && (
                                                <ul className="mt-1 space-y-0.5 text-[13px] font-medium text-emerald-950">
                                                    {statusData.supervisors.map((supName, index) => (
                                                        <li key={index}>
                                                            Pembimbing {index + 1}: {supName}
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </div>
                                        <Link
                                            href="/mahasiswa/bimbingan"
                                            className="inline-flex shrink-0 items-center justify-center rounded-[8px] bg-emerald-600 px-4 py-2.5 text-[13px] font-semibold text-white transition hover:bg-emerald-700"
                                        >
                                            Mulai Bimbingan →
                                        </Link>
                                    </div>
                                </section>
                            ) : (
                                <section className="rounded-[12px] border border-amber-300 bg-amber-50 p-5 text-[13px] text-amber-950 shadow-2xs">
                                    <div className="flex items-start gap-3">
                                        <AlertCircle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                                        <div className="space-y-1">
                                            <h2 className="font-display text-[17px] font-bold text-amber-950">
                                                Menunggu Plotting Dosen Pembimbing oleh Kaprodi
                                            </h2>
                                            <p className="leading-relaxed text-amber-900">
                                                Hasil perbaikan Seminar Proposal Anda telah disetujui Dewan Penguji. Saat ini Anda sedang menunggu Kaprodi menentukan Dosen Pembimbing I &amp; II sebelum tahap Bimbingan dan Kartu Bimbingan dibuka.
                                            </p>
                                        </div>
                                    </div>
                                </section>
                            )
                        )}

                        {/* Dokumen Unduhan (tampil dinamis sesuai hasil penilaian & status selesai) */}
                        {statusData.downloads.length > 0 && (
                            <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                                {statusData.downloads.map((doc) => (
                                    <div key={doc.sectionTitle} className="space-y-2">
                                        <p className="text-[15px] font-medium text-brand-navy">
                                            {doc.sectionTitle}
                                        </p>
                                        <div className="flex items-center justify-between gap-3 rounded-[12px] border border-dashed border-brand-sky bg-white p-5">
                                            <div className="flex min-w-0 items-center gap-3.5">
                                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] bg-brand-sky">
                                                    <img
                                                        src="/images/figma/icons/file-doc.svg"
                                                        alt=""
                                                        className="shrink-0"
                                                    />
                                                </div>
                                                <div className="min-w-0">
                                                    <p className="truncate text-[15px] font-medium text-brand-navy">
                                                        {doc.fileName}
                                                    </p>
                                                    <p className="text-[13px] text-brand-navy/80">
                                                        {doc.subtitle}
                                                    </p>
                                                </div>
                                            </div>

                                            <a
                                                href={doc.downloadUrl}
                                                className="inline-flex h-10 shrink-0 items-center justify-center rounded-[8px] border border-[#c9d3e6] bg-[#f2f7ff] px-3.5 transition hover:bg-brand-sky/40"
                                                aria-label={`Unduh ${doc.sectionTitle}`}
                                            >
                                                <img
                                                    src="/images/figma/icons/download-dark.svg"
                                                    alt=""
                                                    className="shrink-0"
                                                />
                                            </a>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {isFailed && (
                            /* Varian Tidak Lulus: Banner + Tombol Daftar Ulang */
                            <section className="flex flex-col gap-4 rounded-[12px] border border-rose-200 bg-rose-50/70 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-[14px] font-medium text-brand-navy">
                                    Silakan perbaiki proposal sebelum mendaftar kembali pada gelombang berikutnya.
                                </p>
                                <button
                                    type="button"
                                    onClick={() => setActiveView('form')}
                                    className="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-[8px] bg-brand-gold px-5 py-2.5 text-[14px] font-semibold text-brand-navy transition hover:brightness-95 sm:self-center"
                                >
                                    <RotateCcw className="h-4 w-4 shrink-0" />
                                    <span>Daftar Ulang</span>
                                </button>
                            </section>
                        )}

                        {requiresRevision && (
                            /* Perbaikan Proposal (hanya muncul bila ada keputusan revisi) */
                            <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <h2 className="font-display text-[20px] font-semibold text-brand-primary sm:text-[22px]">
                                        Perbaikan Proposal
                                    </h2>
                                    {revisionSubmission && (
                                        <button
                                            type="button"
                                            onClick={() => setShowRevisionForm((prev) => !prev)}
                                            className="inline-flex items-center gap-1.5 rounded-[8px] border border-brand-sky-border bg-white px-3.5 py-1.5 text-[12px] font-semibold text-brand-primary transition hover:bg-[#eef4ff]"
                                        >
                                            <RotateCcw className="h-3.5 w-3.5" />
                                            <span>{showRevisionForm ? 'Tutup Form Unggah Ulang' : 'Unggah Ulang Perbaikan'}</span>
                                        </button>
                                    )}
                                </div>

                                {revisionSubmission && (
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-[13px]">
                                        <div className="min-w-0">
                                            <p className="font-semibold text-emerald-800">
                                                Berkas Perbaikan Terkirim
                                            </p>
                                            <p className="truncate font-medium text-brand-navy">
                                                {revisionSubmission.fileName} ({revisionSubmission.fileSize} · {revisionSubmission.submittedAt})
                                            </p>
                                        </div>
                                        <span className="rounded-full border border-emerald-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                            Menunggu / Diproses Penguji
                                        </span>
                                    </div>
                                )}

                                {showRevisionForm && (
                                    <form onSubmit={handleRevisionSubmit} className="space-y-4">
                                        <FileUploadRow
                                            id="sempro-revision-file"
                                            label="File perbaikan proposal (PDF)"
                                            required
                                            accept=".pdf"
                                            iconSrc="/images/figma/icons/file-doc.svg"
                                            file={revisionForm.data.revision_file}
                                            existingName={revisionSubmission?.fileName}
                                            existingSubtitle={
                                                revisionSubmission
                                                    ? `${revisionSubmission.fileSize} · Dikirim ${revisionSubmission.submittedAt}`
                                                    : 'Format PDF, maksimal 15 MB'
                                            }
                                            error={revisionForm.errors.revision_file}
                                            onChange={(e) => {
                                                revisionForm.clearErrors('revision_file');
                                                revisionForm.setData('revision_file', e.target.files?.[0] ?? null);
                                            }}
                                        />

                                        <div className="flex flex-wrap items-center justify-end gap-3 pt-1">
                                            <button
                                                type="submit"
                                                disabled={revisionForm.processing}
                                                className="inline-flex h-[44px] items-center justify-center rounded-[8px] bg-[#1bb354] px-6 text-[14px] font-medium text-white transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                {revisionForm.processing
                                                    ? 'Mengirim...'
                                                    : revisionSubmission
                                                      ? 'Kirim Ulang Perbaikan'
                                                      : 'Kirim Perbaikan'}
                                            </button>
                                        </div>
                                    </form>
                                )}
                            </section>
                        )}
                    </div>
                )}
            </div>

            <NextStepModal
                open={nextStepInfo !== null}
                onClose={() => setNextStepInfo(null)}
                badge={nextStepInfo?.badge}
                title={nextStepInfo?.title ?? ''}
                description={nextStepInfo?.description ?? ''}
                primaryAction={{ label: 'Ke Beranda', href: '/mahasiswa/beranda' }}
                secondaryLabel="Tetap di Halaman"
            />
        </MahasiswaLayout>
    );
}

interface FileUploadRowProps {
    id: string;
    label: string;
    required?: boolean;
    accept: string;
    iconSrc: string;
    file: File | null;
    existingName?: string;
    existingSubtitle: string;
    error?: string;
    onChange: (event: ChangeEvent<HTMLInputElement>) => void;
}

function FileUploadRow({
    id,
    label,
    required = false,
    accept,
    iconSrc,
    file,
    existingName,
    existingSubtitle,
    error,
    onChange,
}: FileUploadRowProps) {
    const hasFile = Boolean(file || existingName);
    const displayName = file?.name ?? existingName ?? 'Belum ada berkas dipilih';
    const displaySub = file ? `${formatSize(file.size)} · Siap diunggah` : existingSubtitle;

    return (
        <div className="space-y-1.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <label htmlFor={id} className="block text-[15px] font-medium text-brand-navy">
                    {label} {required && <span className="text-brand-primary">*</span>}
                </label>
                <span
                    className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                        hasFile
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                            : 'border-slate-200 bg-slate-100 text-[#5c6a84]'
                    }`}
                >
                    {hasFile && <CheckCircle2 className="h-3 w-3" />}
                    <span>
                        {file ? 'Siap diunggah' : existingName ? 'Sudah diunggah' : 'Belum diunggah'}
                    </span>
                </span>
            </div>

            <div
                className={`flex flex-col gap-3 rounded-[12px] p-5 transition sm:flex-row sm:items-center sm:justify-between ${
                    hasFile
                        ? 'border border-emerald-300 bg-emerald-50/70'
                        : 'border border-dashed border-[#bfd2f2] bg-[#f8fbff]'
                }`}
            >
                <div className="flex min-w-0 items-center gap-4">
                    <div
                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                            hasFile ? 'bg-emerald-100' : 'bg-[#e3edfc]'
                        }`}
                    >
                        <img src={iconSrc} alt="" className="shrink-0" />
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-[15px] font-medium text-brand-navy">
                            {displayName}
                        </p>
                        <p className="text-[13px] text-brand-navy/80">{displaySub}</p>
                    </div>
                </div>

                <label
                    htmlFor={id}
                    className={`inline-flex cursor-pointer items-center justify-center self-start rounded-[8px] border px-4 py-1.5 text-[14px] font-medium transition sm:self-center ${
                        hasFile
                            ? 'border-emerald-300 bg-white text-emerald-700 hover:bg-emerald-50'
                            : 'border-[#c9d3e6] bg-white text-brand-navy hover:border-brand-primary hover:text-brand-primary'
                    }`}
                >
                    {hasFile ? 'Ganti' : 'Pilih Berkas'}
                    <input
                        id={id}
                        type="file"
                        accept={accept}
                        onChange={onChange}
                        className="sr-only"
                    />
                </label>
            </div>

            {error && <p className="text-[13px] font-medium text-rose-600">{error}</p>}
        </div>
    );
}
