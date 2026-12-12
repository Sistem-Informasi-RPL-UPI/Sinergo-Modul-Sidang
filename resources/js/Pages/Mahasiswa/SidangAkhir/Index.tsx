import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Calendar,
    CheckCircle2,
    Clock,
    MapPin,
    RotateCcw,
    User,
} from 'lucide-react';
import { useEffect, useState, type ChangeEvent, type FormEvent } from 'react';
import DraftRestoredBanner from '@/Components/DraftRestoredBanner';
import FormErrorBanner from '@/Components/FormErrorBanner';
import LegacyArchiveBanner from '@/Components/LegacyArchiveBanner';
import NextStepModal from '@/Components/NextStepModal';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import { clearDraft, loadDraft, saveDraft } from '@/utils/draftUploadStore';
import type {
    LegacyArchiveInfo,
    SharedPageProps,
    SidangAkhirRegistrationData,
    SidangAkhirRequirementItem,
    SidangAkhirRevisionData,
    SidangAkhirStatusData,
    StudentSummary,
} from '@/types';

interface SidangAkhirProps extends SharedPageProps {
    student: StudentSummary;
    kelayakanCompleted: boolean;
    prefilledTitle: string;
    supervisors: string[];
    registration: SidangAkhirRegistrationData | null;
    revisionSubmission: SidangAkhirRevisionData | null;
    requirements: SidangAkhirRequirementItem[];
    statusData: SidangAkhirStatusData;
    initialView: 'form' | 'status';
    legacyArchive?: LegacyArchiveInfo | null;
}

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function SidangAkhirIndex({
    student,
    kelayakanCompleted,
    prefilledTitle,
    supervisors,
    registration,
    revisionSubmission,
    requirements,
    statusData,
    initialView,
    legacyArchive,
    flash,
}: SidangAkhirProps) {
    const [activeView, setActiveView] = useState<'form' | 'status'>(initialView);
    const [draftRestored, setDraftRestored] = useState(false);
    const [showRevisionForm, setShowRevisionForm] = useState(!revisionSubmission);
    const draftKey = `sinergo_draft_sidang_akhir_${student.nim}`;

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        title: string;
        draft_file: File | null;
        turnitin_file: File | null;
        sias_screenshot_file: File | null;
        akmawa_doc_file: File | null;
        ptesol_file: File | null;
        competency_file: File | null;
    }>({
        title: registration?.title ?? prefilledTitle,
        draft_file: null,
        turnitin_file: null,
        sias_screenshot_file: null,
        akmawa_doc_file: null,
        ptesol_file: null,
        competency_file: null,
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
            const hasFiles = Object.values(saved.files).some((f) => f instanceof File);
            if (restoredTitle === '' && !hasFiles) return;

            setData((prev) => ({
                ...prev,
                title: restoredTitle || prev.title,
                draft_file: saved.files.draft_file ?? prev.draft_file,
                turnitin_file: saved.files.turnitin_file ?? prev.turnitin_file,
                sias_screenshot_file: saved.files.sias_screenshot_file ?? prev.sias_screenshot_file,
                akmawa_doc_file: saved.files.akmawa_doc_file ?? prev.akmawa_doc_file,
                ptesol_file: saved.files.ptesol_file ?? prev.ptesol_file,
                competency_file: saved.files.competency_file ?? prev.competency_file,
            }));
            setDraftRestored(true);
        });
        return () => {
            cancelled = true;
        };
    }, [activeView, draftKey]);

    const persistDraft = (next: typeof data) => {
        void saveDraft(draftKey, {
            textFields: { title: next.title },
            files: {
                draft_file: next.draft_file,
                turnitin_file: next.turnitin_file,
                sias_screenshot_file: next.sias_screenshot_file,
                akmawa_doc_file: next.akmawa_doc_file,
                ptesol_file: next.ptesol_file,
                competency_file: next.competency_file,
            },
            updatedAt: Date.now(),
        });
    };

    const handleDiscardDraft = () => {
        void clearDraft(draftKey);
        setDraftRestored(false);
        setData({
            title: registration?.title ?? prefilledTitle,
            draft_file: null,
            turnitin_file: null,
            sias_screenshot_file: null,
            akmawa_doc_file: null,
            ptesol_file: null,
            competency_file: null,
        });
    };

    const handleFilePick = (
        field:
            | 'draft_file'
            | 'turnitin_file'
            | 'sias_screenshot_file'
            | 'akmawa_doc_file'
            | 'ptesol_file'
            | 'competency_file',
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
        post('/mahasiswa/sidang-akhir', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                void clearDraft(draftKey);
                setDraftRestored(false);
                setActiveView('status');
                setNextStepInfo({
                    badge: 'Sidang Akhir (Ujian Skripsi)',
                    title: 'Pendaftaran Berhasil Dikirim',
                    description:
                        'Berkas pendaftaran Sidang Akhir telah diterima. Pastikan sudah mengisi formulir Akmawa, lalu pantau verifikasi, plotting penguji, dan jadwal sidang dari Kaprodi.',
                });
            },
        });
    };

    const handleRevisionSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        revisionForm.post('/mahasiswa/sidang-akhir/perbaikan', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                revisionForm.reset('revision_file');
                setShowRevisionForm(false);
                setNextStepInfo({
                    badge: 'Perbaikan Sidang Akhir',
                    title: 'Berkas Perbaikan Terkirim',
                    description:
                        'Berkas perbaikan akhir berhasil diunggah. Menunggu ACC berjenjang dari Dosen Pembimbing lalu seluruh Dewan Penguji sebelum membuka tahap Yudisium.',
                });
            },
        });
    };

    const kelayakanError = (errors as Record<string, string | undefined>).kelayakan;
    const isFastTrackBypassed = Boolean(legacyArchive?.isBypassed);
    const isFailed = statusData.conclusionTone === 'failed';
    const hasResultPhase = isFailed || statusData.finalScore !== '-';
    const requiresRevision =
        statusData.requiresRevision ?? (!isFailed && statusData.conclusionTone === 'revision');
    const isAwaitingSupervisorGrade =
        !hasResultPhase && statusData.conclusionLabel.includes('Menunggu Nilai Pembimbing');
    const displayedTitle =
        registration?.title ??
        prefilledTitle ??
        'Judul Skripsi Contoh: Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web';

    return (
        <MahasiswaLayout activeMenu="pendaftaran" student={student} canvasClassName="bg-brand-canvas">
            <Head title="Sidang Akhir" />

            <div className="space-y-7">
                {/* Breadcrumb & Header (seragam dengan Sempro & Kelayakan) */}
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
                            Sidang Akhir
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

                {!isFastTrackBypassed && (!kelayakanCompleted || kelayakanError) && (
                    <div className="flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                {kelayakanError ??
                                    'Sidang Kelayakan beserta konfirmasi pembimbing dan penguji harus diselesaikan sebelum mendaftar Sidang Akhir.'}
                            </span>
                        </div>
                        <Link
                            href="/mahasiswa/sidang-kelayakan"
                            className="inline-flex shrink-0 items-center self-start rounded-[8px] bg-amber-600 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-700 sm:self-center"
                        >
                            Ke Sidang Kelayakan →
                        </Link>
                    </div>
                )}

                {/* Shared Top Cards: Data Mahasiswa (left) + Syarat Pendaftaran (right) */}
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

                            <ul className="mt-4 space-y-2.5 text-[14px] text-brand-navy sm:text-[15px]">
                                {requirements.map((item) => (
                                    <li key={item.label} className="flex items-center gap-2.5">
                                        {item.met ? (
                                            <img
                                                src="/images/figma/icons/check-circle-green.svg"
                                                alt=""
                                                className="shrink-0"
                                            />
                                        ) : (
                                            <AlertCircle className="h-[17px] w-[17px] shrink-0 text-amber-600" />
                                        )}
                                        <span>{item.label}</span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>

                {isFastTrackBypassed ? null : activeView === 'form' ? (
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <DraftRestoredBanner visible={draftRestored} onDiscard={handleDiscardDraft} />

                        {/* Papan Informasi Akmawa */}
                        <div className="flex items-start gap-3.5 rounded-[14px] border-2 border-amber-400 bg-gradient-to-r from-amber-50 via-orange-50/80 to-amber-50 px-5 py-4 text-[13px] text-amber-950 shadow-sm">
                            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-2xs">
                                <AlertCircle className="h-5 w-5" />
                            </div>
                            <div className="space-y-1.5">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-full bg-amber-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                        WAJIB DILAKUKAN
                                    </span>
                                    <p className="font-display text-[16px] font-bold text-amber-950">
                                        Papan Informasi Pendaftaran Akmawa
                                    </p>
                                </div>
                                <p className="leading-relaxed text-amber-900">
                                    Sebelum mengirimkan berkas di halaman ini, mahasiswa wajib mengisi{' '}
                                    <span className="font-bold text-amber-950 underline decoration-amber-400 underline-offset-2">
                                        formulir pendaftaran Sidang Akhir di Akmawa
                                    </span>{' '}
                                    terlebih dahulu serta menyiapkan dokumentasi bukti pendaftarannya untuk diunggah pada bagian Berkas Pendaftaran di bawah.
                                </p>
                            </div>
                        </div>

                        <p className="text-[15px] text-brand-navy">
                            Lengkapi pengisian berkas dibawah ini untuk mendaftar sidang Sidang Akhir
                        </p>

                        {/* Data Pendaftaran (Figma 1575:13242) */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Data Pendaftaran
                            </h2>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="sidang-akhir-title"
                                    className="block text-[15px] font-medium text-brand-navy"
                                >
                                    Judul Skripsi <span className="text-brand-primary">*</span>
                                </label>
                                <input
                                    id="sidang-akhir-title"
                                    type="text"
                                    value={data.title}
                                    onChange={(e) => {
                                        clearErrors('title');
                                        const val = e.target.value;
                                        const next = { ...data, title: val };
                                        setData('title', val);
                                        persistDraft(next);
                                    }}
                                    placeholder="Masukkan judul akhir skripsi..."
                                    className="w-full rounded-[8px] border border-brand-sky bg-[#eff4fc] px-4 py-2.5 text-[15px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                />
                                <p className="text-[13px] font-light text-[#7d8590]">
                                    Terisi otomatis dari SK Pembimbing, dapat disesuaikan apabila terdapat perubahan minor.
                                </p>
                                {errors.title && (
                                    <p className="text-[13px] font-medium text-rose-600">{errors.title}</p>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <p className="text-[13px] font-medium text-brand-navy">Pembimbing 1</p>
                                    <div className="rounded-[8px] border border-brand-sky bg-brand-card-soft px-4 py-2.5 text-[15px] text-brand-navy">
                                        {supervisors[0] ?? 'Yulia Retnowati, M.Kom.'}
                                    </div>
                                </div>
                                <div className="space-y-1.5">
                                    <p className="text-[13px] font-medium text-brand-navy">Pembimbing 2</p>
                                    <div className="rounded-[8px] border border-brand-sky bg-brand-card-soft px-4 py-2.5 text-[15px] text-brand-navy">
                                        {supervisors[1] ?? 'Siti Aminah, S.T., M.T.'}
                                    </div>
                                </div>
                            </div>
                        </section>

                        {/* Berkas Pendaftaran: 4 Berkas (Figma 1575:13242) */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Berkas Pendaftaran
                            </h2>

                            <div className="space-y-5">
                                <FileUploadRow
                                    id="sidang-akhir-draft"
                                    label="Softfile Skripsi (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.draft_file}
                                    existingName={registration?.draftFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.draftFileSize} · Softfile Skripsi Final`
                                            : 'Pilih berkas PDF (maksimal 15 MB)'
                                    }
                                    error={errors.draft_file}
                                    onChange={(e) => handleFilePick('draft_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-turnitin"
                                    label="Turn It In File Skripsi (PDF · Kurang dari 20%)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.turnitin_file}
                                    existingName={registration?.turnitinFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.turnitinFileSize} · Laporan Turnitin (< 20%)`
                                            : 'Pilih berkas PDF, tingkat kesamaan < 20% (maksimal 10 MB)'
                                    }
                                    error={errors.turnitin_file}
                                    onChange={(e) => handleFilePick('turnitin_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-sias"
                                    label="Screenshot Pendaftaran pada SIAS (JPG/PNG/JPEG/PDF)"
                                    required
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.sias_screenshot_file}
                                    existingName={registration?.siasScreenshotFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.siasScreenshotFileSize} · Screenshot pendaftaran SIAS`
                                            : 'Format JPG, PNG, JPEG, atau PDF (maksimal 5 MB)'
                                    }
                                    error={errors.sias_screenshot_file}
                                    onChange={(e) => handleFilePick('sias_screenshot_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-akmawa"
                                    label="Dokumentasi Pendaftaran di Akmawa (JPG/PNG/JPEG/PDF)"
                                    required
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.akmawa_doc_file}
                                    existingName={registration?.akmawaDocFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.akmawaDocFileSize} · Dokumentasi Akmawa`
                                            : 'Bukti pengisian formulir Sidang Akhir di Akmawa (maksimal 5 MB)'
                                    }
                                    error={errors.akmawa_doc_file}
                                    onChange={(e) => handleFilePick('akmawa_doc_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-ptesol"
                                    label="Sertifikat PTESOL / TOEFL dan Sejenisnya yang Diakui UPI"
                                    required
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.ptesol_file}
                                    existingName={registration?.ptesolFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.ptesolFileSize} · Sertifikat kemampuan bahasa`
                                            : 'Format PDF, JPG, JPEG, atau PNG (maksimal 5 MB)'
                                    }
                                    error={errors.ptesol_file}
                                    onChange={(e) => handleFilePick('ptesol_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-competency"
                                    label="Sertifikat Kompetensi"
                                    required
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.competency_file}
                                    existingName={registration?.competencyFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.competencyFileSize} · Sertifikat kompetensi bidang`
                                            : 'Format PDF, JPG, JPEG, atau PNG (maksimal 5 MB)'
                                    }
                                    error={errors.competency_file}
                                    onChange={(e) => handleFilePick('competency_file', e)}
                                />
                            </div>
                        </section>

                        {/* Indikator Otomatis Form Catatan Perbaikan Sidang Kelayakan */}
                        <section className="flex flex-col gap-3 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex items-start gap-3">
                                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] bg-brand-sky/70">
                                    <img
                                        src="/images/figma/icons/verified-badge.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                </div>
                                <div>
                                    <h2 className="font-display text-[18px] font-semibold text-brand-navy sm:text-[20px]">
                                        Form Catatan Perbaikan Sidang Kelayakan
                                    </h2>
                                    <p className="mt-0.5 text-[13px] text-[#7d8590]">
                                        Terverifikasi otomatis beserta ceklis ACC Pembimbing &amp; Dewan Penguji dari sistem — diteruskan langsung ke Kaprodi tanpa perlu unggah ulang.
                                    </p>
                                </div>
                            </div>

                            {kelayakanCompleted ? (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-[#1bb354] px-3.5 py-1 text-[13px] font-medium text-white sm:self-center">
                                    <img
                                        src="/images/figma/icons/check-white.svg"
                                        alt=""
                                        className="h-3.5 w-3.5 shrink-0"
                                    />
                                    <span>Selesai</span>
                                </span>
                            ) : (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-amber-500 px-3.5 py-1 text-[13px] font-medium text-white sm:self-center">
                                    <Clock className="h-3.5 w-3.5 shrink-0" />
                                    <span>Menunggu</span>
                                </span>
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
                                disabled={processing || !kelayakanCompleted}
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
                                Pantau tahapan status sidang akhirmu disini!
                            </p>
                        </div>

                        {/* Stepper 5 Tahap Seragam */}
                        <section className="rounded-[12px] border border-brand-sky bg-white p-5 sm:p-6">
                            <div className="grid grid-cols-1 gap-4 xl:grid-cols-5">
                                {statusData.steps.map((step, idx) => {
                                    const completed = step.state === 'completed';

                                    return (
                                        <div
                                            key={step.number}
                                            className="relative flex flex-row items-center gap-3 xl:flex-col xl:text-center"
                                        >
                                            {idx < statusData.steps.length - 1 && (
                                                <div
                                                    className={`hidden h-[2px] xl:block xl:absolute xl:left-[calc(50%+24px)] xl:right-[calc(-50%+24px)] xl:top-[20px] ${
                                                        completed ? 'bg-[#1bb354]' : 'bg-slate-200'
                                                    }`}
                                                    aria-hidden="true"
                                                />
                                            )}

                                            <div
                                                className={`relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${
                                                    completed
                                                        ? 'bg-[#1bb354] text-white'
                                                        : 'border border-brand-sky bg-[#f2f7ff] text-brand-primary'
                                                }`}
                                            >
                                                {completed ? (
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
                                                    {completed ? 'Selesai' : 'Menunggu Pelaksanaan'}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </section>

                        {statusData.conclusionLabel.includes('Perlu melengkapi berkas') && (
                            <section className="flex flex-col gap-3 rounded-[12px] border border-rose-200 bg-rose-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-start gap-2.5 text-[13px] text-rose-900">
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                                    <span>
                                        Berkas pendaftaran dikembalikan oleh Kaprodi. Silakan perbarui dan unggah ulang berkas persyaratan Sidang Akhir Anda.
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

                        {!hasResultPhase ? (
                            /* Fase 1: Jadwal Sidang Full-Width (Figma 1577:13471) */
                            <section className="space-y-4">
                                {isAwaitingSupervisorGrade && (
                                    <div className="flex items-start gap-2.5 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] font-medium text-amber-900">
                                        <Clock className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                                        <span>{statusData.conclusionLabel}</span>
                                    </div>
                                )}

                                <div className="flex items-center gap-2.5 rounded-[10px] bg-brand-sky px-5 py-3 text-[15px] font-semibold text-brand-navy">
                                    <Calendar className="h-4 w-4 shrink-0" />
                                    <span>{statusData.schedule.dateLabel}</span>
                                </div>

                                <div className="space-y-4 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p className="text-[12px] font-semibold text-brand-primary">
                                                NIM {student.nim}
                                            </p>
                                            <h2 className="mt-0.5 font-display text-[20px] font-semibold text-brand-navy">
                                                {student.name}
                                            </h2>
                                        </div>

                                        <div className="inline-flex flex-wrap items-center gap-3 rounded-[8px] border border-brand-sky bg-white px-4 py-2 text-[13px] font-medium text-brand-navy">
                                            <span className="inline-flex items-center gap-1.5">
                                                <Clock className="h-4 w-4 text-brand-primary" />
                                                {statusData.schedule.timeSlot}
                                            </span>
                                            <span className="hidden h-4 w-px bg-brand-sky sm:block" />
                                            <span className="inline-flex items-center gap-1.5">
                                                <MapPin className="h-4 w-4 text-brand-primary" />
                                                {statusData.schedule.roomName}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="rounded-[10px] border border-brand-sky bg-white p-4">
                                        <p className="text-[12px] font-medium text-[#6f7a91]">
                                            Judul Skripsi
                                        </p>
                                        <p className="mt-1 text-[15px] font-semibold text-brand-navy">
                                            &ldquo;{displayedTitle}&rdquo;
                                        </p>
                                    </div>

                                    <div className="grid grid-cols-1 gap-4 pt-1 text-[13px] text-brand-navy md:grid-cols-2">
                                        <div>
                                            <p className="font-semibold">Dosen Pembimbing</p>
                                            <ol className="mt-1.5 list-decimal space-y-1 pl-4 text-brand-navy/90">
                                                {statusData.supervisors.map((sup, i) => (
                                                    <li key={i}>Pembimbing {i + 1}: {sup}</li>
                                                ))}
                                            </ol>
                                        </div>

                                        <div>
                                            <p className="font-semibold">Tim Penguji</p>
                                            <ol className="mt-1.5 list-decimal space-y-1 pl-4 text-brand-navy/90">
                                                {statusData.examiners.map((ex) => (
                                                    <li key={ex.order}>Penguji {ex.order}: {ex.name}</li>
                                                ))}
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        ) : (
                            /* Fase 2: Hasil, 3 Unduhan Revisi & Perbaikan Skripsi / Daftar Ulang (Figma 1577:13723 & 1577:14083) */
                            <div className="space-y-6">
                                <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                                    <div className="flex items-center justify-between gap-3">
                                        <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                            Hasil
                                        </h2>
                                        <img
                                            src="/images/figma/icons/info.svg"
                                            alt=""
                                            className="h-4 w-4 shrink-0"
                                        />
                                    </div>

                                    <div className="grid grid-cols-1 gap-4 rounded-[12px] border border-brand-sky bg-[#f7f9ff] p-4 sm:grid-cols-12 sm:items-center">
                                        <div className="sm:col-span-3">
                                            <p className="text-[13px] font-medium text-[#6f7a91]">
                                                Skor akhir
                                            </p>
                                            <p className="mt-0.5 text-[28px] font-semibold leading-tight text-brand-navy">
                                                {statusData.finalScore}
                                            </p>
                                        </div>

                                        <div className="sm:col-span-3">
                                            <p className="text-[13px] font-medium text-[#6f7a91]">
                                                Nilai Mutu
                                            </p>
                                            <p className="mt-0.5 text-[28px] font-semibold leading-tight text-brand-navy">
                                                {statusData.gradeLetter}
                                            </p>
                                        </div>

                                        <div className="space-y-1.5 sm:col-span-6 sm:text-right">
                                            <p className="text-[13px] font-medium text-[#6f7a91]">
                                                Kesimpulan
                                            </p>
                                            <span
                                                className={`inline-flex items-center gap-1.5 rounded-full px-4 py-1 text-[13px] font-medium text-white ${
                                                    isFailed ? 'bg-[#b3261e]' : 'bg-[#1bb354]'
                                                }`}
                                            >
                                                {isFailed ? (
                                                    <AlertCircle className="h-3.5 w-3.5 shrink-0" />
                                                ) : (
                                                    <img
                                                        src="/images/figma/icons/check-white.svg"
                                                        alt=""
                                                        className="h-3.5 w-3.5 shrink-0"
                                                    />
                                                )}
                                                <span>{statusData.conclusionLabel}</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div className="space-y-4">
                                        <h3 className="font-display text-[20px] font-medium text-brand-primary">
                                            Catatan Penguji
                                        </h3>

                                        <div className="space-y-4">
                                            {statusData.examiners.map((examiner) => (
                                                <article
                                                    key={examiner.order}
                                                    className="rounded-[12px] border border-brand-sky bg-white p-4 sm:p-5"
                                                >
                                                    <header className="flex items-center gap-2 border-b border-brand-sky/70 pb-2.5">
                                                        <User className="h-4 w-4 shrink-0 text-brand-primary" />
                                                        <h4 className="text-[16px] font-medium text-brand-navy">
                                                            {examiner.name}
                                                        </h4>
                                                    </header>

                                                    <div className="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                                                        <div>
                                                            <p className="text-[13px] font-semibold text-brand-navy">
                                                                Tata tulis
                                                            </p>
                                                            <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                                {examiner.tataTulis}
                                                            </p>
                                                        </div>

                                                        <div>
                                                            <p className="text-[13px] font-semibold text-brand-navy">
                                                                Penguasaan konsep/teori dasar
                                                            </p>
                                                            <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                                {examiner.penguasaanKonsep}
                                                            </p>
                                                        </div>

                                                        <div>
                                                            <p className="text-[13px] font-semibold text-brand-navy">
                                                                Substansi penelitian
                                                            </p>
                                                            <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                                {examiner.substansiPenelitian}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </article>
                                            ))}
                                        </div>
                                    </div>
                                </section>

                                {/* Kartu Unduhan Form Perbaikan Sidang Akhir Resmi */}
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

                                {isFailed ? (
                                    <section className="flex flex-col gap-4 rounded-[12px] border border-rose-200 bg-rose-50/70 p-5 sm:flex-row sm:items-center sm:justify-between">
                                        <p className="text-[14px] font-medium text-brand-navy">
                                            Silakan perbaiki naskah skripsi sesuai masukan penguji sebelum mendaftar ulang.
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
                                ) : requiresRevision ? (
                                    /* Perbaikan Skripsi (Figma 1577:13723) */
                                    <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                                        <div className="flex flex-wrap items-center justify-between gap-3">
                                            <h2 className="font-display text-[20px] font-semibold text-brand-primary sm:text-[22px]">
                                                Perbaikan Skripsi
                                            </h2>
                                            {revisionSubmission && (
                                                <button
                                                    type="button"
                                                    onClick={() => setShowRevisionForm((prev) => !prev)}
                                                    className="inline-flex items-center gap-1.5 rounded-[8px] border border-brand-sky-border bg-white px-3.5 py-1.5 text-[12px] font-semibold text-brand-primary transition hover:bg-[#eef4ff]"
                                                >
                                                    <RotateCcw className="h-3.5 w-3.5" />
                                                    <span>
                                                        {showRevisionForm
                                                            ? 'Tutup Form Unggah Ulang'
                                                            : 'Unggah Ulang Perbaikan'}
                                                    </span>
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
                                                    Diproses Pembimbing &amp; Penguji
                                                </span>
                                            </div>
                                        )}

                                        {showRevisionForm && (
                                            <form onSubmit={handleRevisionSubmit} className="space-y-4">
                                                <FileUploadRow
                                                    id="sidang-akhir-revision-file"
                                                    label="File perbaikan skripsi (PDF)"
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
                                ) : (
                                    <section className="flex flex-col gap-3 rounded-[12px] border border-emerald-200 bg-emerald-50/80 p-5 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="flex items-start gap-2.5 text-[14px] font-medium text-emerald-900">
                                            <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                                            <span>
                                                Sidang Akhir Anda telah dinyatakan lulus dan disetujui. Tahap Yudisium sudah terbuka.
                                            </span>
                                        </div>
                                        <Link
                                            href="/mahasiswa/yudisium"
                                            className="inline-flex shrink-0 items-center justify-center rounded-[8px] bg-[#1bb354] px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-[#179948]"
                                        >
                                            Ke Yudisium →
                                        </Link>
                                    </section>
                                )}
                            </div>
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
                    {hasFile ? 'Ganti Berkas' : 'Pilih Berkas'}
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
