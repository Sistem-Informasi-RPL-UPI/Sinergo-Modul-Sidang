import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Archive,
    Award,
    Building2,
    Calendar,
    Camera,
    CheckCircle2,
    Clock,
    FileBadge,
    FileCheck2,
    FileSearch,
    FileText,
    GitBranch,
    GraduationCap,
    QrCode,
    RotateCcw,
    Send,
    UserCheck,
} from 'lucide-react';
import { useEffect, useState, type ChangeEvent, type FormEvent, type ReactNode } from 'react';
import DraftRestoredBanner from '@/Components/DraftRestoredBanner';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import { clearDraft, loadDraft, saveDraft } from '@/utils/draftUploadStore';
import type {
    SharedPageProps,
    StudentSummary,
    YudisiumRegistrationData,
    YudisiumRequirementItem,
    YudisiumStatusData,
} from '@/types';

interface YudisiumProps extends SharedPageProps {
    student: StudentSummary;
    sidangAkhirCompleted: boolean;
    registration: YudisiumRegistrationData | null;
    requirements: YudisiumRequirementItem[];
    statusData: YudisiumStatusData;
    initialView: 'form' | 'status';
}

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function YudisiumIndex({
    student,
    sidangAkhirCompleted,
    registration,
    requirements,
    statusData,
    initialView,
    flash,
}: YudisiumProps) {
    const [activeView, setActiveView] = useState<'form' | 'status'>(initialView);
    const [qrisLoadFailed, setQrisLoadFailed] = useState(false);
    const [draftRestored, setDraftRestored] = useState(false);
    const draftKey = `sinergo_draft_yudisium_${student.nim}`;

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        git_repo_url: string;
        source_code_zip: File | null;
        declaration_accepted: boolean;
        final_thesis_file: File | null;
        turnitin_file: File | null;
        repository_receipt_file: File | null;
        ieee_article_file: File | null;
        article_submit_proof_file: File | null;
        linkedin_screenshot_file: File | null;
        library_handover_photo_file: File | null;
        alumni_donation_proof_file: File | null;
    }>({
        git_repo_url: registration?.gitRepoUrl ?? '',
        source_code_zip: null,
        declaration_accepted: false,
        final_thesis_file: null,
        turnitin_file: null,
        repository_receipt_file: null,
        ieee_article_file: null,
        article_submit_proof_file: null,
        linkedin_screenshot_file: null,
        library_handover_photo_file: null,
        alumni_donation_proof_file: null,
    });

    useEffect(() => {
        if (activeView !== 'form') return;
        let cancelled = false;
        loadDraft(draftKey).then((saved) => {
            if (cancelled || !saved) return;
            const restoredRepo =
                typeof saved.textFields.git_repo_url === 'string' ? saved.textFields.git_repo_url : '';
            const hasFiles = Object.values(saved.files).some((f) => f instanceof File);
            if (restoredRepo === '' && !hasFiles) return;

            setData((prev) => ({
                ...prev,
                git_repo_url: restoredRepo || prev.git_repo_url,
                source_code_zip: saved.files.source_code_zip ?? prev.source_code_zip,
                final_thesis_file: saved.files.final_thesis_file ?? prev.final_thesis_file,
                turnitin_file: saved.files.turnitin_file ?? prev.turnitin_file,
                repository_receipt_file: saved.files.repository_receipt_file ?? prev.repository_receipt_file,
                ieee_article_file: saved.files.ieee_article_file ?? prev.ieee_article_file,
                article_submit_proof_file: saved.files.article_submit_proof_file ?? prev.article_submit_proof_file,
                linkedin_screenshot_file: saved.files.linkedin_screenshot_file ?? prev.linkedin_screenshot_file,
                library_handover_photo_file: saved.files.library_handover_photo_file ?? prev.library_handover_photo_file,
                alumni_donation_proof_file: saved.files.alumni_donation_proof_file ?? prev.alumni_donation_proof_file,
            }));
            setDraftRestored(true);
        });
        return () => {
            cancelled = true;
        };
    }, [activeView, draftKey]);

    const persistDraft = (next: typeof data) => {
        void saveDraft(draftKey, {
            textFields: { git_repo_url: next.git_repo_url },
            files: {
                source_code_zip: next.source_code_zip,
                final_thesis_file: next.final_thesis_file,
                turnitin_file: next.turnitin_file,
                repository_receipt_file: next.repository_receipt_file,
                ieee_article_file: next.ieee_article_file,
                article_submit_proof_file: next.article_submit_proof_file,
                linkedin_screenshot_file: next.linkedin_screenshot_file,
                library_handover_photo_file: next.library_handover_photo_file,
                alumni_donation_proof_file: next.alumni_donation_proof_file,
            },
            updatedAt: Date.now(),
        });
    };

    const handleDiscardDraft = () => {
        void clearDraft(draftKey);
        setDraftRestored(false);
        setData({
            git_repo_url: registration?.gitRepoUrl ?? '',
            source_code_zip: null,
            declaration_accepted: false,
            final_thesis_file: null,
            turnitin_file: null,
            repository_receipt_file: null,
            ieee_article_file: null,
            article_submit_proof_file: null,
            linkedin_screenshot_file: null,
            library_handover_photo_file: null,
            alumni_donation_proof_file: null,
        });
    };

    const handleFilePick = (
        field:
            | 'source_code_zip'
            | 'final_thesis_file'
            | 'turnitin_file'
            | 'repository_receipt_file'
            | 'ieee_article_file'
            | 'article_submit_proof_file'
            | 'linkedin_screenshot_file'
            | 'library_handover_photo_file'
            | 'alumni_donation_proof_file',
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        clearErrors(field);
        const file = event.target.files?.[0] ?? null;
        const next = { ...data, [field]: file };
        setData(field, file);
        persistDraft(next);
    };

    const [nextStepOpen, setNextStepOpen] = useState(false);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/yudisium', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                void clearDraft(draftKey);
                setDraftRestored(false);
                setActiveView('status');
                setNextStepOpen(true);
            },
        });
    };

    const sidangAkhirError = (errors as Record<string, string | undefined>).sidang_akhir;

    return (
        <MahasiswaLayout activeMenu="pendaftaran" student={student} canvasClassName="bg-brand-canvas">
            <Head title="Yudisium" />

            <div className="space-y-7">
                {/* Breadcrumb & Header (seragam dengan Sempro, Kelayakan, Sidang Akhir) */}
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
                            Yudisium
                        </h1>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {(!sidangAkhirCompleted || sidangAkhirError) && (
                    <div className="flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                {sidangAkhirError ??
                                    'Sidang Akhir beserta pengesahan naskah harus diselesaikan sebelum mengajukan pendaftaran Yudisium.'}
                            </span>
                        </div>
                        <Link
                            href="/mahasiswa/sidang-akhir"
                            className="inline-flex shrink-0 items-center self-start rounded-[8px] bg-amber-600 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-700 sm:self-center"
                        >
                            Ke Sidang Akhir →
                        </Link>
                    </div>
                )}

                {/* Shared Top Cards: Data Mahasiswa (left) + Syarat Pendaftaran (right) */}
                <div className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <section className="min-w-0 rounded-[12px] border border-brand-sky bg-[#f2f7ff] px-5 py-5 sm:px-6 xl:col-span-7">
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
                </div>

                {activeView === 'form' ? (
                    <form onSubmit={handleSubmit} className="space-y-6">
                        <DraftRestoredBanner visible={draftRestored} onDiscard={handleDiscardDraft} />

                        <p className="text-[15px] text-brand-navy">
                            Lengkapi pengisian berkas dibawah ini untuk mendaftar Yudisium
                        </p>

                        {/* Unggah Berkas Persyaratan Yudisium (9 Poin Mitra) */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6 shadow-2xs">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Unggah Berkas Persyaratan Yudisium
                            </h2>

                            {/* 1–6 & 8 */}
                            <div className="space-y-4">
                                <YudisiumUploadRow
                                    id="final-thesis-file"
                                    title="Softfile Skripsi yang Sudah di-TTD Semua Berkasnya (Termasuk Pernyataan Tidak Plagiarisme Bermaterai)"
                                    description="Format PDF, maksimal 20 MB. Memuat seluruh lembar pengesahan bertandatangan & surat pernyataan tidak plagiarisme bermaterai."
                                    accept=".pdf"
                                    icon={<FileText className="h-5 w-5 text-brand-primary" />}
                                    file={data.final_thesis_file}
                                    existingName={registration?.finalThesisFileName}
                                    existingSize={registration?.finalThesisFileSize}
                                    error={errors.final_thesis_file}
                                    onChange={(e) => handleFilePick('final_thesis_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="turnitin-yudisium-file"
                                    title="Turn It In File Skripsi (PDF)"
                                    description="Laporan lengkap hasil uji kemiripan Turnitin untuk naskah skripsi final."
                                    accept=".pdf"
                                    icon={<FileSearch className="h-5 w-5 text-brand-primary" />}
                                    file={data.turnitin_file}
                                    existingName={registration?.turnitinFileName}
                                    existingSize={registration?.turnitinFileSize}
                                    error={errors.turnitin_file}
                                    onChange={(e) => handleFilePick('turnitin_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="repository-receipt-file"
                                    title="Screenshot Unggah Mandiri File Skripsi di Repository UPI"
                                    description="Tangkap layar bukti telah mengunggah mandiri naskah skripsi ke Repository UPI (JPG/PNG/JPEG/PDF)."
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    icon={<Building2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.repository_receipt_file}
                                    existingName={registration?.repositoryReceiptFileName}
                                    existingSize={registration?.repositoryReceiptFileSize}
                                    error={errors.repository_receipt_file}
                                    onChange={(e) => handleFilePick('repository_receipt_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="ieee-article-file"
                                    title="Draft Artikel Format IEEE (.docx atau sesuai arahan Pembimbing)"
                                    description="Unggah naskah draft artikel ilmiah berformat IEEE (.docx/.doc/.pdf, maks. 15 MB)."
                                    accept=".doc,.docx,.pdf"
                                    icon={<FileBadge className="h-5 w-5 text-brand-primary" />}
                                    file={data.ieee_article_file}
                                    existingName={registration?.ieeeArticleFileName}
                                    existingSize={registration?.ieeeArticleFileSize}
                                    error={errors.ieee_article_file}
                                    onChange={(e) => handleFilePick('ieee_article_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="article-submit-proof-file"
                                    title="Bukti Submit Artikel"
                                    description="Unggah tangkapan layar / PDF bukti pengiriman (submit) artikel ilmiah ke jurnal/prosiding."
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    icon={<FileCheck2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.article_submit_proof_file}
                                    existingName={registration?.articleSubmitProofFileName}
                                    existingSize={registration?.articleSubmitProofFileSize}
                                    error={errors.article_submit_proof_file}
                                    onChange={(e) => handleFilePick('article_submit_proof_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="linkedin-screenshot-file"
                                    title="Screenshot Akun LinkedIn"
                                    description="Unggah tangkapan layar profil akun LinkedIn mahasiswa (JPG/PNG/JPEG/PDF, maks. 5 MB)."
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    icon={<UserCheck className="h-5 w-5 text-brand-primary" />}
                                    file={data.linkedin_screenshot_file}
                                    existingName={registration?.linkedinScreenshotFileName}
                                    existingSize={registration?.linkedinScreenshotFileSize}
                                    error={errors.linkedin_screenshot_file}
                                    onChange={(e) => handleFilePick('linkedin_screenshot_file', e)}
                                />

                                {/* 7. Berkas Aplikasi: Repo Git ATAU Source Code .zip */}
                                <div className="space-y-4 rounded-[12px] border border-brand-sky bg-white p-4">
                                    <div className="flex items-start gap-2.5">
                                        <GitBranch className="mt-0.5 h-5 w-5 shrink-0 text-brand-primary" />
                                        <div>
                                            <p className="text-[15px] font-medium text-brand-navy">
                                                Berkas Aplikasi (Pilih salah satu atau lengkapi: Repo Git / Source Code .zip){' '}
                                                <span className="text-brand-primary">*</span>
                                            </p>
                                            <p className="text-[12px] text-[#454555]">
                                                Masukkan URL repositori GitHub/GitLab dan/atau unggah arsip Source Code aplikasi (.zip, maks. 50 MB).
                                            </p>
                                        </div>
                                    </div>

                                    <div className="space-y-1.5">
                                        <label
                                            htmlFor="yudisium-git-repo"
                                            className="block text-[13px] font-medium text-brand-navy"
                                        >
                                            URL Repositori Git (GitHub / GitLab)
                                        </label>
                                        <input
                                            id="yudisium-git-repo"
                                            type="url"
                                            value={data.git_repo_url}
                                            onChange={(e) => {
                                                clearErrors('git_repo_url');
                                                const val = e.target.value;
                                                const next = { ...data, git_repo_url: val };
                                                setData('git_repo_url', val);
                                                persistDraft(next);
                                            }}
                                            placeholder="https://github.com/username/project-tugas-akhir"
                                            className="w-full rounded-[8px] border border-brand-sky bg-[#f7f9ff] px-4 py-2.5 text-[14px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                        />
                                        {errors.git_repo_url && (
                                            <p className="text-[13px] font-medium text-rose-600">
                                                {errors.git_repo_url}
                                            </p>
                                        )}
                                    </div>

                                    <YudisiumUploadRow
                                        id="source-code-zip-file"
                                        title="Source Code Aplikasi (.zip)"
                                        description="Opsional jika sudah mengisi URL Repo Git di atas (maksimal 50 MB)."
                                        accept=".zip"
                                        icon={<Archive className="h-5 w-5 text-brand-primary" />}
                                        file={data.source_code_zip}
                                        existingName={registration?.sourceCodeZipFileName ?? undefined}
                                        existingSize={registration?.sourceCodeZipFileSize ?? undefined}
                                        error={errors.source_code_zip}
                                        onChange={(e) => handleFilePick('source_code_zip', e)}
                                    />
                                </div>

                                <YudisiumUploadRow
                                    id="library-handover-photo-file"
                                    title="Foto Sudah Menyerahkan 1 Rangkap Berkas Fisik Skripsi ke Perpustakaan (Jilid Biru Navy)"
                                    description="Unggah foto bukti penyerahan berkas fisik skripsi ke Perpustakaan dalam format JPG/JPEG/PNG (maks. 5 MB)."
                                    accept=".jpg,.jpeg,.png"
                                    icon={<Camera className="h-5 w-5 text-brand-primary" />}
                                    file={data.library_handover_photo_file}
                                    existingName={registration?.libraryHandoverPhotoFileName}
                                    existingSize={registration?.libraryHandoverPhotoFileSize}
                                    error={errors.library_handover_photo_file}
                                    onChange={(e) => handleFilePick('library_handover_photo_file', e)}
                                />

                                {/* 9. Kontribusi Alumni via QRIS RPL UPI */}
                                <div className="space-y-4 rounded-[12px] border border-brand-sky bg-white p-4">
                                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                                        <div className="flex h-28 w-28 shrink-0 flex-col items-center justify-center overflow-hidden rounded-xl border border-[#dce6fb] bg-[#f8fbff] p-2 text-center">
                                            {!qrisLoadFailed ? (
                                                <img
                                                    src="/images/qris-rpl-upi.png"
                                                    alt="QRIS Kontribusi Alumni RPL UPI"
                                                    className="h-full w-full object-contain"
                                                    onError={() => setQrisLoadFailed(true)}
                                                />
                                            ) : (
                                                <div className="flex flex-col items-center gap-1 text-[#5c6a84]">
                                                    <QrCode className="h-8 w-8 text-brand-primary" />
                                                    <span className="text-[10px] font-semibold leading-tight">
                                                        QRIS RPL UPI
                                                    </span>
                                                </div>
                                            )}
                                        </div>
                                        <div className="min-w-0 space-y-1">
                                            <p className="text-[15px] font-medium text-brand-navy">
                                                Kontribusi Alumni — Donasi melalui QRIS RPL UPI <span className="text-brand-primary">*</span>
                                            </p>
                                            <p className="text-[13px] leading-relaxed text-[#454555]">
                                                Tidak ada ketentuan minimal nominal. Kontribusi digunakan untuk Dana Abadi pengembangan Ikatan Alumni RPL UPI / Mahasiswa RPL UPI. Unggah bukti transfer/donasi di bawah ini.
                                            </p>
                                        </div>
                                    </div>

                                    <YudisiumUploadRow
                                        id="alumni-donation-proof-file"
                                        title="Bukti Donasi QRIS RPL UPI"
                                        description="Format JPG, PNG, JPEG, atau PDF (maksimal 5 MB)."
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        icon={<QrCode className="h-5 w-5 text-brand-primary" />}
                                        file={data.alumni_donation_proof_file}
                                        existingName={registration?.alumniDonationProofFileName}
                                        existingSize={registration?.alumniDonationProofFileSize}
                                        error={errors.alumni_donation_proof_file}
                                        onChange={(e) => handleFilePick('alumni_donation_proof_file', e)}
                                    />
                                </div>
                            </div>

                            {/* Pengingat Penyerahan Berkas Fisik Prodi & Spesifikasi Jilid */}
                            <div className="flex items-start gap-3 rounded-[10px] border border-amber-200 bg-amber-50 p-4 text-[13px] leading-relaxed text-amber-950">
                                <AlertCircle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                                <div className="space-y-1">
                                    <p className="font-semibold">
                                        Jangan lupa untuk menyerahkan 1 rangkap berkas Fisik Skripsi untuk di Prodi.
                                    </p>
                                    <p>
                                        <span className="font-semibold">Note:</span> Untuk Cover Jilid berkas Skripsi merk{' '}
                                        <span className="font-semibold">Omega no : 55 (Biru Navy)</span>.
                                    </p>
                                </div>
                            </div>

                            {/* Checklist Pernyataan Kebenaran Data */}
                            <div className="space-y-1.5 pt-2">
                                <label className="flex cursor-pointer items-start gap-3 rounded-[8px] bg-[#e9eef6] p-4 text-[13px] leading-[1.6] text-[#161c22]">
                                    <input
                                        type="checkbox"
                                        checked={data.declaration_accepted}
                                        onChange={(e) => {
                                            clearErrors('declaration_accepted');
                                            setData('declaration_accepted', e.target.checked);
                                        }}
                                        className="mt-1 h-4 w-4 shrink-0 rounded border-[#c9d3e6] text-brand-primary focus:ring-brand-primary"
                                    />
                                    <span>
                                        Saya menyatakan dengan sesungguhnya bahwa seluruh data, naskah skripsi final, dan berkas administratif yang diajukan adalah benar, orisinal, serta telah disetujui oleh Dewan Penguji dan Ketua Program Studi Rekayasa Perangkat Lunak UPI Kampus Cibiru. Apabila di kemudian hari terdapat ketidaksesuaian, saya bersedia menerima sanksi akademik yang berlaku.
                                    </span>
                                </label>
                                {errors.declaration_accepted && (
                                    <p className="text-[13px] font-medium text-rose-600">
                                        {errors.declaration_accepted}
                                    </p>
                                )}
                            </div>
                        </section>

                        {/* Indikator Otomatis Form Perbaikan Sidang Akhir */}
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
                                        Form Perbaikan Sidang Akhir
                                    </h2>
                                    <p className="mt-0.5 text-[13px] text-[#7d8590]">
                                        Terverifikasi otomatis beserta ceklis ACC Dewan Penguji dari sistem — diteruskan langsung ke Kaprodi tanpa perlu unggah ulang.
                                    </p>
                                </div>
                            </div>

                            {sidangAkhirCompleted ? (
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
                                    Mengunggah berkas yudisium {progress.percentage ?? 0}%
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
                                disabled={processing || !sidangAkhirCompleted}
                                className="inline-flex h-[48px] items-center justify-center gap-2 rounded-[8px] bg-[#1bb354] px-8 text-[15px] font-medium text-white transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Send className="h-4 w-4 shrink-0" />
                                <span>{processing ? 'Mengirim...' : 'Kirim Pendaftaran'}</span>
                            </button>
                        </div>
                    </form>
                ) : (
                    <div className="space-y-6">
                        <p className="text-[15px] text-brand-navy">
                            Pantau proses verifikasi berkas, jadwal pelaksanaan yudisium, serta hasil yudisium Anda di sini.
                        </p>

                        {/* Stepper 4 Tahap Yudisium */}
                        <section className="rounded-[12px] border border-brand-sky bg-white p-5 sm:p-6">
                            <div className="grid grid-cols-1 gap-4 xl:grid-cols-4">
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

                        {/* Jadwal Yudisium & Hasil */}
                        <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#eff4fc] p-5 shadow-2xs sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-brand-sky pb-3">
                                <div className="flex items-center gap-2">
                                    <Calendar className="h-5 w-5 shrink-0 text-brand-deep" />
                                    <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                        Jadwal Yudisium &amp; Hasil
                                    </h2>
                                </div>
                                <span
                                    className={`inline-flex items-center rounded-full border px-3 py-1 text-[11px] font-semibold ${
                                        statusData.yudisiumSchedule.status === 'approved'
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                            : statusData.yudisiumSchedule.status === 'scheduled'
                                              ? 'border-sky-200 bg-sky-50 text-sky-800'
                                              : 'border-amber-200 bg-amber-50 text-amber-800'
                                    }`}
                                >
                                    {statusData.yudisiumSchedule.statusLabel}
                                </span>
                            </div>

                            <div className="rounded-[10px] border border-[#dce6fb] bg-white p-4">
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p className="text-[12px] font-medium text-[#5c6a84]">
                                            Tanggal Pelaksanaan Yudisium
                                        </p>
                                        <p className="mt-1 font-display text-[20px] font-bold text-brand-deep">
                                            {statusData.yudisiumSchedule.dateLabel}
                                        </p>
                                    </div>
                                    {statusData.yudisiumSchedule.status === 'pending_check' && (
                                        <button
                                            type="button"
                                            onClick={() => setActiveView('form')}
                                            className="inline-flex w-fit items-center gap-1.5 rounded-[8px] border border-brand-sky-border bg-[#f4f8ff] px-3.5 py-2 text-[12px] font-semibold text-brand-primary transition hover:bg-[#e8f0ff]"
                                        >
                                            <RotateCcw className="h-3.5 w-3.5" />
                                            <span>Unggah Ulang Berkas Yudisium</span>
                                        </button>
                                    )}
                                </div>
                                <p className="mt-1.5 text-[13px] leading-relaxed text-[#454555]">
                                    {statusData.yudisiumSchedule.note}
                                </p>
                            </div>

                            {statusData.yudisiumSchedule.status === 'approved' && (
                                <>
                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                        <div className="flex items-center justify-between gap-3 rounded-[10px] bg-brand-deep p-5 text-white shadow-2xs">
                                            <div className="flex items-center gap-3.5">
                                                <GraduationCap className="h-6 w-6 shrink-0 text-brand-sky-border" />
                                                <div>
                                                    <p className="text-[12px] text-brand-sky-border">
                                                        Hasil Yudisium
                                                    </p>
                                                    <p className="mt-0.5 text-[16px] font-semibold">
                                                        {statusData.graduationStatus}
                                                    </p>
                                                </div>
                                            </div>
                                            <CheckCircle2 className="h-5 w-5 shrink-0 text-white" />
                                        </div>

                                        <div className="flex items-center justify-between gap-3 rounded-[10px] bg-[#1bb354] p-5 text-white shadow-2xs">
                                            <div className="flex items-center gap-3.5">
                                                <Award className="h-6 w-6 shrink-0 text-white" />
                                                <div>
                                                    <p className="text-[12px] text-emerald-100">
                                                        Predikat Kelulusan
                                                    </p>
                                                    <p className="mt-0.5 text-[16px] font-semibold">
                                                        {statusData.predicateLabel}
                                                    </p>
                                                </div>
                                            </div>
                                            <CheckCircle2 className="h-5 w-5 shrink-0 text-white" />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div className="rounded-[12px] border border-brand-sky bg-white p-5 shadow-2xs">
                                            <p className="text-[13px] text-[#454555]">
                                                Indeks Prestasi Kumulatif
                                            </p>
                                            <p className="mt-1 flex items-baseline gap-1.5">
                                                <span className="font-display text-[32px] font-bold leading-tight text-brand-deep">
                                                    {statusData.gpa}
                                                </span>
                                                <span className="text-[13px] text-[#454555]">/ 4.00</span>
                                            </p>
                                            <p className="mt-1 text-[12px] font-light text-[#1c6586]">
                                                {statusData.gpaNote}
                                            </p>
                                        </div>

                                        <div className="rounded-[12px] border border-brand-sky bg-white p-5 shadow-2xs">
                                            <p className="text-[13px] text-[#454555]">
                                                Beban Studi Diselesaikan
                                            </p>
                                            <p className="mt-1 flex items-baseline gap-1.5">
                                                <span className="font-display text-[32px] font-bold leading-tight text-brand-deep">
                                                    {statusData.totalCredits}
                                                </span>
                                                <span className="text-[13px] text-[#454555]">SKS</span>
                                            </p>
                                            <p className="mt-1 text-[12px] font-light text-[#1c6586]">
                                                {statusData.creditsNote}
                                            </p>
                                        </div>
                                    </div>
                                </>
                            )}
                        </section>
                    </div>
                )}
            </div>

            <NextStepModal
                open={nextStepOpen}
                onClose={() => setNextStepOpen(false)}
                badge="Pendaftaran Yudisium"
                title="Pendaftaran Yudisium Berhasil Dikirim"
                description="Seluruh berkas kelulusan telah dikirim. Jangan lupa menyerahkan 1 rangkap berkas fisik skripsi berjilid Biru Navy ke Prodi, lalu pantau verifikasi IPK/SKS, penjadwalan, dan pengesahan Yudisium dari Kaprodi."
                primaryAction={{ label: 'Ke Beranda', href: '/mahasiswa/beranda' }}
                secondaryLabel="Tetap di Halaman"
            />
        </MahasiswaLayout>
    );
}

interface YudisiumUploadRowProps {
    id: string;
    title: string;
    description: string;
    accept: string;
    icon: ReactNode;
    file: File | null;
    existingName?: string;
    existingSize?: string;
    error?: string;
    onChange: (event: ChangeEvent<HTMLInputElement>) => void;
}

function YudisiumUploadRow({
    id,
    title,
    description,
    accept,
    icon,
    file,
    existingName,
    existingSize,
    error,
    onChange,
}: YudisiumUploadRowProps) {
    const hasFile = Boolean(file || existingName);

    return (
        <div className="space-y-1.5">
            <div
                className={`flex flex-col gap-3 rounded-[12px] p-4 transition sm:flex-row sm:items-center sm:justify-between ${
                    hasFile
                        ? 'border border-emerald-300 bg-emerald-50/70'
                        : 'border border-dashed border-[#bfd2f2] bg-[#f8fbff]'
                }`}
            >
                <div className="flex min-w-0 items-start gap-3.5">
                    <div
                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                            hasFile ? 'bg-emerald-100' : 'bg-[#e3edfc]'
                        }`}
                    >
                        {icon}
                    </div>

                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="text-[15px] font-medium text-brand-navy">
                                {title} <span className="text-brand-primary">*</span>
                            </p>
                            <span
                                className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                    hasFile
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : 'border-slate-200 bg-slate-100 text-[#5c6a84]'
                                }`}
                            >
                                {file ? 'Siap diunggah' : existingName ? 'Sudah diunggah' : 'Belum diunggah'}
                            </span>
                        </div>
                        <p className="mt-0.5 text-[13px] text-[#454555]">{description}</p>

                        {(file || existingName) && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-emerald-800">
                                <img
                                    src="/images/figma/icons/check-circle-green.svg"
                                    alt=""
                                    className="h-3.5 w-3.5 shrink-0"
                                />
                                <span className="truncate">{file?.name ?? existingName}</span>
                                <span className="shrink-0 text-emerald-700">
                                    ({file ? formatSize(file.size) : existingSize})
                                </span>
                            </p>
                        )}
                    </div>
                </div>

                <label
                    htmlFor={id}
                    className={`inline-flex shrink-0 cursor-pointer items-center justify-center self-start rounded-[8px] border px-4 py-1.5 text-[13px] font-medium shadow-2xs transition sm:self-center ${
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
