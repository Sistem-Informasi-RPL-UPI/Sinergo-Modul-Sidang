import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Award,
    BookOpen,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    FileBadge,
    FileCheck2,
    FileText,
    GitBranch,
    GraduationCap,
    Image,
    Languages,
    Receipt,
    Send,
} from 'lucide-react';
import { useState, type ChangeEvent, type FormEvent, type ReactNode } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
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

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        git_repo_url: string;
        declaration_accepted: boolean;
        final_thesis_file: File | null;
        repository_receipt_file: File | null;
        library_clearance_file: File | null;
        diploma_birth_cert_file: File | null;
        graduation_photo_file: File | null;
        finance_clearance_file: File | null;
    }>({
        git_repo_url: registration?.gitRepoUrl ?? '',
        declaration_accepted: false,
        final_thesis_file: null,
        repository_receipt_file: null,
        library_clearance_file: null,
        diploma_birth_cert_file: null,
        graduation_photo_file: null,
        finance_clearance_file: null,
    });

    const handleFilePick = (
        field:
            | 'final_thesis_file'
            | 'repository_receipt_file'
            | 'library_clearance_file'
            | 'diploma_birth_cert_file'
            | 'graduation_photo_file'
            | 'finance_clearance_file',
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        clearErrors(field);
        const file = event.target.files?.[0] ?? null;
        setData(field, file);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/yudisium', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setActiveView('status');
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
                        <p className="text-[15px] text-brand-navy">
                            Lengkapi pengisian berkas dibawah ini untuk mendaftar Yudisium
                        </p>

                        {/* Unggah Berkas Persyaratan Yudisium (Figma 1577:14423) */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6 shadow-2xs">
                            <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                Unggah Berkas Persyaratan Yudisium
                            </h2>

                            {/* URL Repositori Source Code Aplikasi */}
                            <div className="space-y-1.5 rounded-[12px] border border-brand-sky bg-white p-4">
                                <label
                                    htmlFor="yudisium-git-repo"
                                    className="flex items-center gap-2 text-[15px] font-medium text-brand-navy"
                                >
                                    <GitBranch className="h-4 w-4 shrink-0 text-brand-primary" />
                                    <span>
                                        URL Repositori Source Code Aplikasi (GitHub / GitLab){' '}
                                        <span className="text-brand-primary">*</span>
                                    </span>
                                </label>
                                <input
                                    id="yudisium-git-repo"
                                    type="url"
                                    value={data.git_repo_url}
                                    onChange={(e) => {
                                        clearErrors('git_repo_url');
                                        setData('git_repo_url', e.target.value);
                                    }}
                                    placeholder="https://github.com/username/project-tugas-akhir"
                                    className="w-full rounded-[8px] border border-brand-sky bg-[#f7f9ff] px-4 py-2.5 text-[14px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                />
                                <p className="text-[12px] text-[#454555]">
                                    Digunakan Prodi sebagai arsip kode sumber aplikasi tugas akhir (pengganti unggahan arsip ZIP besar).
                                </p>
                                {errors.git_repo_url && (
                                    <p className="text-[13px] font-medium text-rose-600">
                                        {errors.git_repo_url}
                                    </p>
                                )}
                            </div>

                            {/* 6 File Upload Rows */}
                            <div className="space-y-4">
                                <YudisiumUploadRow
                                    id="final-thesis-file"
                                    title="Softfile Naskah Skripsi Final (Lengkap Lembar Pengesahan)"
                                    description="Format PDF, maksimal 20 MB. Sudah termasuk lembar pengesahan TTD/barcode."
                                    accept=".pdf"
                                    icon={<FileText className="h-5 w-5 text-brand-primary" />}
                                    file={data.final_thesis_file}
                                    existingName={registration?.finalThesisFileName}
                                    existingSize={registration?.finalThesisFileSize}
                                    error={errors.final_thesis_file}
                                    onChange={(e) => handleFilePick('final_thesis_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="repository-receipt-file"
                                    title="Bukti Unggah Repositori Perpustakaan UPI (PDF)"
                                    description="Bukti tanda terima deposit repositori daring UPI Kampus Cibiru."
                                    accept=".pdf"
                                    icon={<Building2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.repository_receipt_file}
                                    existingName={registration?.repositoryReceiptFileName}
                                    existingSize={registration?.repositoryReceiptFileSize}
                                    error={errors.repository_receipt_file}
                                    onChange={(e) => handleFilePick('repository_receipt_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="library-clearance-file"
                                    title="Surat Bebas Pustaka Universitas & Fakultas (PDF)"
                                    description="Surat keterangan tidak memiliki pinjaman buku dari Perpustakaan Pusat UPI & Cibiru."
                                    accept=".pdf"
                                    icon={<FileCheck2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.library_clearance_file}
                                    existingName={registration?.libraryClearanceFileName}
                                    existingSize={registration?.libraryClearanceFileSize}
                                    error={errors.library_clearance_file}
                                    onChange={(e) => handleFilePick('library_clearance_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="diploma-birth-cert-file"
                                    title="Ijazah Terakhir / Akta Kelahiran Legalisir (PDF)"
                                    description="Untuk validasi penulisan nama, tempat dan tanggal lahir pada ijazah sarjana."
                                    accept=".pdf"
                                    icon={<FileBadge className="h-5 w-5 text-brand-primary" />}
                                    file={data.diploma_birth_cert_file}
                                    existingName={registration?.diplomaBirthCertFileName}
                                    existingSize={registration?.diplomaBirthCertFileSize}
                                    error={errors.diploma_birth_cert_file}
                                    onChange={(e) => handleFilePick('diploma_birth_cert_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="graduation-photo-file"
                                    title="Pasfoto Wisuda Formal (Format JPG/PNG, 4x6)"
                                    description="Latar belakang merah polos, mengenakan jas/blazer hitam dan kemeja putih rapi sesuai pedoman wisuda UPI."
                                    accept=".jpg,.jpeg,.png"
                                    icon={<Image className="h-5 w-5 text-brand-primary" />}
                                    file={data.graduation_photo_file}
                                    existingName={registration?.graduationPhotoFileName}
                                    existingSize={registration?.graduationPhotoFileSize}
                                    error={errors.graduation_photo_file}
                                    onChange={(e) => handleFilePick('graduation_photo_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="finance-clearance-file"
                                    title="Bukti Bebas Tunggakan IKK / Keuangan UPI (PDF)"
                                    description="Surat keterangan lunas kewajiban keuangan universitas dari Kasubag Keuangan UPI Kampus Cibiru."
                                    accept=".pdf"
                                    icon={<Receipt className="h-5 w-5 text-brand-primary" />}
                                    file={data.finance_clearance_file}
                                    existingName={registration?.financeClearanceFileName}
                                    existingSize={registration?.financeClearanceFileSize}
                                    error={errors.finance_clearance_file}
                                    onChange={(e) => handleFilePick('finance_clearance_file', e)}
                                />

                                {/* Auto-detected SIAK Item: PTESOL/TOEFL */}
                                <div className="flex flex-col gap-3 rounded-[12px] border border-brand-sky bg-brand-card p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex items-start gap-3.5">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] bg-[#c4e7ff] text-brand-primary">
                                            <Languages className="h-5 w-5" />
                                        </div>
                                        <div>
                                            <p className="text-[15px] font-medium text-brand-navy">
                                                Sertifikat Kemampuan Bahasa Inggris (PTESOL/TOEFL) *
                                            </p>
                                            <p className="mt-0.5 text-[13px] text-[#454555]">
                                                Standar minimum skor S1 Rekayasa Perangkat Lunak UPI: ≥ 450
                                            </p>
                                            <p className="mt-1 flex flex-wrap items-center gap-1.5 text-[13px] font-medium text-brand-navy">
                                                <img
                                                    src="/images/figma/icons/check-circle-green.svg"
                                                    alt=""
                                                    className="h-3.5 w-3.5 shrink-0"
                                                />
                                                <span>Terdeteksi di SIAK: Skor 510 (PTESOL Balai Bahasa UPI)</span>
                                                <span className="text-brand-primary">· Memenuhi Syarat</span>
                                            </p>
                                        </div>
                                    </div>

                                    <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-[#1bb354] px-3.5 py-1 text-[12px] font-medium text-white sm:self-center">
                                        <img
                                            src="/images/figma/icons/check-white.svg"
                                            alt=""
                                            className="h-3 w-3 shrink-0"
                                        />
                                        <span>Diterima</span>
                                    </span>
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
                            Pantau kemajuan verifikasi berkas yudisium, SK Yudisium, dan persiapan wisuda di sini!
                        </p>

                        {/* Stepper 5 Tahap Seragam */}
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

                        {/* Status Kelulusan + Predikat Kelulusan Sejajar (Figma 1577:14635) */}
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div className="flex items-center justify-between gap-3 rounded-[10px] bg-brand-deep p-5 text-white shadow-2xs">
                                <div className="flex items-center gap-3.5">
                                    <GraduationCap className="h-6 w-6 shrink-0 text-brand-sky-border" />
                                    <div>
                                        <p className="text-[12px] text-brand-sky-border">
                                            Status Kelulusan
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

                        {/* Metrik IPK & Beban Studi 2 Kolom (Figma 1577:14635) */}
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

                        {/* Agenda & Pelaksanaan Wisuda Full-Width (Figma 1577:14635) */}
                        <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#eff4fc] p-6 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-brand-sky pb-3">
                                <Calendar className="h-5 w-5 shrink-0 text-brand-deep" />
                                <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                    Agenda &amp; Pelaksanaan Wisuda
                                </h2>
                            </div>

                            <div className="flex items-start gap-4 rounded-[8px] bg-white p-4">
                                <div className="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-[8px] bg-[#c4e7ff] text-brand-deep">
                                    <span className="text-[11px] font-bold uppercase leading-none">
                                        {statusData.ceremony.monthShort}
                                    </span>
                                    <span className="font-display text-[20px] font-extrabold leading-none">
                                        {statusData.ceremony.day}
                                    </span>
                                </div>

                                <div className="min-w-0">
                                    <p className="text-[15px] font-semibold leading-snug text-brand-deep">
                                        {statusData.ceremony.title}
                                    </p>
                                    <p className="mt-1 text-[13px] text-[#454555]">
                                        {statusData.ceremony.location}
                                    </p>
                                    <p className="mt-1 text-[12px] font-light text-[#454555]">
                                        {statusData.ceremony.sessionTime}
                                    </p>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div className="rounded-[8px] bg-white p-3.5">
                                    <p className="text-[12px] font-light text-[#454555]">
                                        Peminjaman Toga
                                    </p>
                                    <p className="mt-1 text-[13px] font-semibold text-brand-deep">
                                        {statusData.ceremony.togaInfo}
                                    </p>
                                </div>
                                <div className="rounded-[8px] bg-white p-3.5">
                                    <p className="text-[12px] font-light text-[#454555]">
                                        Undangan Orang Tua
                                    </p>
                                    <p className="mt-1 text-[13px] font-semibold text-brand-deep">
                                        {statusData.ceremony.parentQuota}
                                    </p>
                                </div>
                            </div>

                            <a
                                href={statusData.ceremony.guideUrl}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-[8px] border border-brand-deep bg-white px-4 py-2.5 text-[13px] font-semibold text-brand-deep transition hover:bg-brand-deep hover:text-white"
                            >
                                <BookOpen className="h-4 w-4 shrink-0" />
                                <span>Panduan Teknis Wisuda UPI (.rtf)</span>
                            </a>
                        </section>

                        {/* Penerbitan Dokumen Resmi & Unduhan Full-Width (Figma 1577:14635) */}
                        <section className="space-y-4 rounded-[12px] border border-brand-sky bg-[#eff4fc] p-6 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-brand-sky pb-3">
                                <FileCheck2 className="h-5 w-5 shrink-0 text-brand-deep" />
                                <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                    Penerbitan Dokumen Resmi &amp; Unduhan
                                </h2>
                            </div>

                            <div className="space-y-3">
                                {statusData.documents.map((doc) => (
                                    <div
                                        key={doc.key}
                                        className="flex flex-col gap-4 rounded-[8px] bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="flex items-start gap-4">
                                            <div
                                                className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                                                    doc.available
                                                        ? 'bg-brand-primary text-white'
                                                        : 'bg-[#e3e8f0] text-[#454555]'
                                                }`}
                                            >
                                                {doc.available ? (
                                                    <FileCheck2 className="h-5 w-5" />
                                                ) : (
                                                    <Clock className="h-5 w-5" />
                                                )}
                                            </div>

                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <p className="text-[15px] font-semibold text-brand-deep">
                                                        {doc.title}
                                                    </p>
                                                    <span
                                                        className={`rounded-[4px] px-2 py-0.5 text-[11px] font-semibold ${
                                                            doc.badgeTone === 'primary'
                                                                ? 'bg-brand-deep text-white'
                                                                : 'border border-brand-deep bg-[#ffdf9b] text-brand-deep'
                                                        }`}
                                                    >
                                                        {doc.badgeLabel}
                                                    </span>
                                                </div>
                                                <p className="mt-1 text-[13px] text-[#454555]">
                                                    {doc.description}
                                                </p>
                                                <p className="mt-1 text-[12px] font-light text-[#454555]">
                                                    {doc.meta}
                                                </p>
                                            </div>
                                        </div>

                                        {doc.available && doc.downloadUrl ? (
                                            <a
                                                href={doc.downloadUrl}
                                                className="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-[8px] border border-brand-deep bg-brand-deep px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-brand-primary sm:self-center"
                                            >
                                                <img
                                                    src="/images/figma/icons/download.svg"
                                                    alt=""
                                                    className="h-3.5 w-3.5 shrink-0"
                                                />
                                                <span>{doc.buttonLabel}</span>
                                            </a>
                                        ) : (
                                            <span className="inline-flex shrink-0 cursor-not-allowed items-center justify-center gap-2 self-start rounded-[8px] bg-[#e3e8f0] px-4 py-2 text-[13px] font-semibold text-[#454555] opacity-80 sm:self-center">
                                                <Clock className="h-3.5 w-3.5 shrink-0" />
                                                <span>{doc.buttonLabel}</span>
                                            </span>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </section>
                    </div>
                )}
            </div>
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
                className={`flex flex-col gap-3 rounded-[12px] border border-brand-sky p-4 sm:flex-row sm:items-center sm:justify-between ${
                    hasFile ? 'bg-brand-card' : 'bg-[#f7f9ff]'
                }`}
            >
                <div className="flex min-w-0 items-start gap-3.5">
                    <div
                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                            hasFile ? 'bg-[#c4e7ff]' : 'bg-[#e9eef6]'
                        }`}
                    >
                        {icon}
                    </div>

                    <div className="min-w-0">
                        <p className="text-[15px] font-medium text-brand-navy">
                            {title} <span className="text-brand-primary">*</span>
                        </p>
                        <p className="mt-0.5 text-[13px] text-[#454555]">{description}</p>

                        {(file || existingName) && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-brand-navy">
                                <img
                                    src="/images/figma/icons/check-circle-green.svg"
                                    alt=""
                                    className="h-3.5 w-3.5 shrink-0"
                                />
                                <span className="truncate">{file?.name ?? existingName}</span>
                                <span className="shrink-0 text-[#454555]">
                                    ({file ? formatSize(file.size) : existingSize})
                                </span>
                            </p>
                        )}
                    </div>
                </div>

                <label
                    htmlFor={id}
                    className="inline-flex shrink-0 cursor-pointer items-center justify-center self-start rounded-[8px] border border-[#c9d3e6] bg-white px-4 py-1.5 text-[13px] font-medium text-brand-navy shadow-2xs transition hover:border-brand-primary hover:text-brand-primary sm:self-center"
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
