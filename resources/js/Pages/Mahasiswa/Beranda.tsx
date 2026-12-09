import { Head, Link } from '@inertiajs/react';
import { AlertCircle, CheckCircle2 } from 'lucide-react';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type {
    DefenseScheduleItem,
    ResumeProgressSummary,
    SharedPageProps,
    StudentSummary,
    ThesisStageCard,
} from '@/types';

interface BerandaProps extends SharedPageProps {
    student: StudentSummary;
    featuredScheduleDate: string;
    featuredSchedules: DefenseScheduleItem[];
    stages: ThesisStageCard[];
    resumeProgress: ResumeProgressSummary;
}

const RESUME_STEPS = [
    {
        step: 1,
        title: 'Pilih sidang',
        description: 'Cari jadwal tersedia',
    },
    {
        step: 2,
        title: 'Unduh template',
        description: 'Format dokumen cetak',
    },
    {
        step: 3,
        title: 'Tulis tangan & TTD Kaprodi',
        description: 'Isi ringkasan materi',
    },
    {
        step: 4,
        title: 'Unggah scan',
        description: 'Bebas batas waktu',
    },
] as const;

const STATUS_BADGE_MAP = {
    approved: {
        label: 'Sah',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    pending: {
        label: 'Menunggu Verifikasi',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    rejected: {
        label: 'Perlu Diperbaiki',
        className: 'border-rose-200 bg-rose-50 text-rose-700',
    },
} as const;

export default function Beranda({
    student,
    featuredScheduleDate,
    featuredSchedules,
    stages,
    resumeProgress,
    flash,
}: BerandaProps) {
    const percentage = Math.min(
        100,
        Math.round((resumeProgress.approvedCount / Math.max(1, resumeProgress.requiredCount)) * 100),
    );
    const radius = 32;
    const circumference = 2 * Math.PI * radius;
    const strokeDashoffset = circumference - (percentage / 100) * circumference;

    return (
        <MahasiswaLayout activeMenu="beranda" student={student} canvasClassName="bg-brand-canvas">
            <Head title="Beranda Mahasiswa" />

            <div className="space-y-8">
                {flash?.warning && (
                    <div
                        role="alert"
                        className="flex items-center gap-2.5 rounded-[14px] border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] font-medium text-amber-900"
                    >
                        <AlertCircle className="h-4 w-4 shrink-0 text-amber-600" />
                        <span>{flash.warning}</span>
                    </div>
                )}

                {/* Hero Banner */}
                <section
                    className="relative overflow-hidden rounded-[24px] px-6 py-8 shadow-[0_18px_36px_rgba(3,0,183,0.13)] sm:px-10 sm:py-11 xl:min-h-[292px]"
                    style={{
                        backgroundImage:
                            'linear-gradient(151.89deg, rgb(3, 0, 168) 7.74%, rgb(24, 22, 202) 55.07%, rgb(74, 74, 219) 92.26%)',
                    }}
                >
                    <div
                        className="pointer-events-none absolute -top-60 right-[-120px] hidden h-[460px] w-[460px] rounded-full border border-white/15 shadow-[0_0_0_55px_rgba(255,255,255,0.04),0_0_0_110px_rgba(255,255,255,0.02)] xl:block"
                        aria-hidden="true"
                    />

                    <div className="relative z-10 flex flex-col justify-between gap-8 xl:flex-row xl:items-center">
                        <div className="max-w-[548px]">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-brand-gold-pill px-3 py-1.5 text-[10px] font-bold text-[#775400]">
                                <img
                                    src="/images/figma/icons/hero-badge.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <span>Portal Sidang Terpadu</span>
                            </span>

                            <h1 className="mt-4 font-display text-[26px] font-normal leading-[1.2] tracking-[-0.03em] text-white sm:text-[32px]">
                                Selamat Datang di Beranda,
                                <span className="block font-bold text-brand-gold-pill">
                                    {student.name}!
                                </span>
                            </h1>

                            <p className="mt-3 max-w-[490px] text-[12px] leading-[1.6] text-white/75 sm:text-[13px]">
                                Periksa tanggal, catat progres, dan tuntaskan setiap tahapan sidang dalam satu tempat.
                            </p>
                        </div>

                        {/* Visual Dekoratif & Maskot */}
                        <div className="relative mx-auto hidden h-[240px] w-[355px] shrink-0 xl:mx-0 xl:block">
                            <div
                                className="absolute left-[56px] top-[34px] h-[220px] w-[220px] rounded-full border border-white/20"
                                aria-hidden="true"
                            />
                            <div
                                className="absolute left-[88px] top-[66px] h-[156px] w-[156px] rounded-full border border-white/20"
                                aria-hidden="true"
                            />

                            <div className="absolute left-[26px] top-[26px] w-[148px] -rotate-3 rounded-[18px] bg-white p-4 shadow-[0_16px_16px_rgba(0,0,50,0.22)]">
                                <div className="flex gap-1">
                                    <span className="h-1.5 w-1.5 rounded-full bg-[#88ccf1]" />
                                    <span className="h-1.5 w-1.5 rounded-full bg-[#88ccf1]" />
                                    <span className="h-1.5 w-1.5 rounded-full bg-[#88ccf1]" />
                                </div>
                                <div className="mt-4 flex items-center gap-2">
                                    <span className="h-5 w-5 rounded-[7px] bg-[#dceeff]" />
                                    <span className="h-2 w-[70px] rounded-full bg-[#e7eaf4]" />
                                </div>
                                <div className="mt-2.5 flex items-center gap-2">
                                    <span className="h-5 w-5 rounded-[7px] bg-[#dceeff]" />
                                    <span className="h-2 w-[70px] rounded-full bg-[#e7eaf4]" />
                                </div>
                            </div>

                            <div className="absolute right-[52px] top-[8px] flex h-[46px] w-[46px] rotate-9 items-center justify-center rounded-[16px] bg-[#88ccf1] shadow-[0_12px_10px_rgba(0,0,50,0.2)]">
                                <img
                                    src="/images/figma/icons/hero-float-1.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                            </div>

                            <div className="absolute left-0 top-[118px] flex h-[46px] w-[46px] -rotate-8 items-center justify-center rounded-[16px] bg-brand-gold-pill shadow-[0_12px_10px_rgba(0,0,50,0.2)]">
                                <img
                                    src="/images/figma/icons/hero-float-2.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                            </div>

                            <img
                                src="/images/figma/hero-mascot.png"
                                alt="Maskot SI RPL UPI"
                                className="pointer-events-none absolute -bottom-11 left-[44px] h-[219px] w-[274px] object-cover"
                            />
                        </div>
                    </div>
                </section>

                {/* Preview Jadwal Sidang Akhir */}
                <section aria-labelledby="jadwal-preview-heading" className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2
                            id="jadwal-preview-heading"
                            className="font-display text-[21px] font-semibold leading-snug text-brand-primary sm:text-[24px]"
                        >
                            Jadwal sidang akhir yang bisa anda tonton
                        </h2>
                        <Link
                            href="/mahasiswa/jadwal-sidang"
                            className="text-[13px] font-semibold text-brand-primary underline-offset-4 hover:underline"
                        >
                            Lihat semua jadwal →
                        </Link>
                    </div>

                    <div>
                        <span className="inline-flex items-center gap-2 rounded-[8px] bg-brand-gold px-4 py-2 font-display text-[16px] font-medium text-brand-navy sm:text-[18px]">
                            <img
                                src="/images/figma/icons/calendar.svg"
                                alt=""
                                className="shrink-0"
                            />
                            <span>{featuredScheduleDate}</span>
                        </span>
                    </div>

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        {featuredSchedules.map((schedule) => (
                            <Link
                                key={schedule.id}
                                href="/mahasiswa/jadwal-sidang"
                                className="flex flex-col gap-4 rounded-[12px] border border-brand-sky bg-brand-card p-5 shadow-[0_4px_6px_rgba(1,1,183,0.06)] transition hover:border-brand-primary/50 hover:shadow-md sm:p-6"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className="text-[13px] font-medium text-brand-primary">
                                            NIM {schedule.nim}
                                        </p>
                                        <h3 className="mt-1 font-display text-[20px] font-medium leading-tight text-brand-primary">
                                            {schedule.studentName}
                                        </h3>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2 rounded-[8px] border border-brand-sky bg-brand-card-soft px-3.5 py-1.5 text-[12px] font-medium text-brand-navy">
                                        <span className="inline-flex items-center gap-1.5">
                                            <img
                                                src="/images/figma/icons/clock.svg"
                                                alt=""
                                                className="shrink-0"
                                            />
                                            <span>{schedule.timeSlot}</span>
                                        </span>
                                        <span className="text-brand-sky" aria-hidden="true">
                                            |
                                        </span>
                                        <span className="inline-flex items-center gap-1.5">
                                            <img
                                                src="/images/figma/icons/room.svg"
                                                alt=""
                                                className="shrink-0"
                                            />
                                            <span>{schedule.roomName}</span>
                                        </span>
                                    </div>
                                </div>

                                <div className="rounded-[8px] border border-[#8fcef3]/60 bg-brand-card-soft px-4 py-2.5">
                                    <p className="text-[12px] font-medium text-brand-navy">
                                        Judul Skripsi
                                    </p>
                                    <p className="mt-1 text-[15px] font-medium leading-relaxed text-brand-navy">
                                        &ldquo;{schedule.thesisTitle}&rdquo;
                                    </p>
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>

                {/* 4 Kartu Tahap Pendaftaran Sidang */}
                <section id="pendaftaran-sidang" aria-labelledby="pendaftaran-heading" className="space-y-4">
                    <h2
                        id="pendaftaran-heading"
                        className="font-display text-[21px] font-semibold leading-snug text-brand-primary sm:text-[24px]"
                    >
                        Pendaftaran Sidang
                    </h2>

                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        {stages.map((stage) => {
                            const isLocked = stage.status === 'locked';
                            const cardContent = (
                                <>
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            {isLocked ? (
                                                <img
                                                    src="/images/figma/icons/lock.svg"
                                                    alt="Terkunci"
                                                    className="shrink-0"
                                                />
                                            ) : (
                                                <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                    {stage.status === 'completed'
                                                        ? 'Lulus (Migrasi)'
                                                        : stage.status === 'in_progress'
                                                          ? 'Terdaftar'
                                                          : 'Terbuka'}
                                                </span>
                                            )}
                                            <span className="rounded-[4px] border border-brand-sky-border bg-brand-card-soft px-1.5 py-0.5 text-[12px] font-normal text-brand-deep">
                                                {stage.orderLabel}
                                            </span>
                                        </div>

                                        <h3 className="mt-3 font-display text-[20px] font-medium leading-snug text-brand-deep">
                                            {stage.title}
                                        </h3>
                                    </div>

                                    <div className="mt-8 border-t border-brand-sky-border pt-4">
                                        <p className="text-[13px] leading-[1.45] text-brand-deep">
                                            {stage.statusMessage}
                                        </p>
                                    </div>
                                </>
                            );

                            if (stage.href) {
                                return (
                                    <Link
                                        key={stage.slug}
                                        id={`tahap-${stage.slug}`}
                                        href={stage.href}
                                        className="flex min-h-[220px] flex-col justify-between rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 transition hover:border-brand-primary hover:shadow-md"
                                    >
                                        {cardContent}
                                    </Link>
                                );
                            }

                            return (
                                <article
                                    key={stage.slug}
                                    id={`tahap-${stage.slug}`}
                                    className="flex min-h-[220px] flex-col justify-between rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 transition hover:border-brand-primary/50"
                                >
                                    {cardContent}
                                </article>
                            );
                        })}
                    </div>
                </section>

                {/* Resume Kehadiran */}
                <section aria-labelledby="resume-heading" className="space-y-4">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <h2
                            id="resume-heading"
                            className="font-display text-[24px] font-semibold leading-tight text-brand-primary sm:text-[28px]"
                        >
                            Resume Kehadiran
                        </h2>

                        <div className="inline-flex items-center gap-2 rounded-[8px] bg-brand-card px-4 py-2 shadow-2xs">
                            <img
                                src="/images/figma/icons/info.svg"
                                alt=""
                                className="shrink-0"
                            />
                            <p className="text-[13px] leading-[18.2px] text-[#454555]">
                                Minimal {resumeProgress.requiredCount} resume sah diperlukan sebelum mendaftar Seminar Proposal
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 xl:grid-cols-12">
                        <div className="flex items-center justify-between gap-4 rounded-[12px] bg-brand-gold p-6 shadow-2xs xl:col-span-4">
                            <div>
                                <p className="text-[12px] font-medium uppercase tracking-[0.65px] text-black">
                                    PROGRES SYARAT
                                </p>
                                <p className="mt-1 text-[24px] font-semibold leading-[33.6px] text-brand-primary">
                                    {resumeProgress.approvedCount} dari {resumeProgress.requiredCount}
                                </p>
                                <p className="mt-1 text-[13px] leading-[18.2px] text-black">
                                    {resumeProgress.isRequirementMet
                                        ? 'Syarat minimal Seminar Proposal terpenuhi'
                                        : 'Resume sah, syarat Seminar Proposal'}
                                </p>
                            </div>

                            <div className="relative flex h-[80px] w-[80px] shrink-0 items-center justify-center">
                                <svg
                                    className="h-[80px] w-[80px] -rotate-90"
                                    viewBox="0 0 80 80"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="40"
                                        cy="40"
                                        r={radius}
                                        fill="none"
                                        stroke="rgba(1, 1, 183, 0.14)"
                                        strokeWidth="8"
                                    />
                                    <circle
                                        cx="40"
                                        cy="40"
                                        r={radius}
                                        fill="none"
                                        stroke="#0101b7"
                                        strokeWidth="8"
                                        strokeLinecap="round"
                                        strokeDasharray={circumference}
                                        strokeDashoffset={strokeDashoffset}
                                    />
                                </svg>
                                <span className="absolute text-[15px] font-semibold text-brand-primary">
                                    {percentage}%
                                </span>
                            </div>
                        </div>

                        <div className="rounded-[12px] bg-brand-card p-6 shadow-2xs xl:col-span-8">
                            <p className="text-[12px] font-medium uppercase tracking-[0.65px] text-[#454555]">
                                ALUR PENGUMPULAN RESUME
                            </p>

                            <div className="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
                                {RESUME_STEPS.map((item) => (
                                    <div
                                        key={item.step}
                                        className="flex flex-col gap-2.5 rounded-[10px] border border-brand-sky/50 bg-white/80 p-3.5"
                                    >
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-primary text-[13px] font-semibold text-white">
                                            {item.step}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="text-[13px] font-semibold leading-[1.35] text-brand-primary">
                                                {item.title}
                                            </p>
                                            <p className="mt-1 text-[12px] leading-[1.35] text-[#454555]">
                                                {item.description}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="rounded-[12px] border border-brand-sky-border bg-white p-5 shadow-2xs">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <h3 className="font-display text-[16px] font-medium text-brand-primary">
                                Riwayat Unggahan Resume ({resumeProgress.items.length})
                            </h3>
                            {resumeProgress.isRequirementMet ? (
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[12px] font-semibold text-emerald-700">
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    Syarat 2/2 Terpenuhi
                                </span>
                            ) : (
                                <Link
                                    href="/mahasiswa/jadwal-sidang"
                                    className="inline-flex items-center rounded-[8px] bg-brand-primary px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-brand-deep"
                                >
                                    Unggah Resume di Jadwal Sidang
                                </Link>
                            )}
                        </div>

                        {resumeProgress.items.length === 0 ? (
                            <p className="pt-3 text-[13px] text-[#454555]">
                                Belum ada berkas resume kehadiran yang dikirim.
                            </p>
                        ) : (
                            <ul className="divide-y divide-slate-100 pt-1">
                                {resumeProgress.items.map((item) => {
                                    const badge = STATUS_BADGE_MAP[item.status];
                                    return (
                                        <li
                                            key={item.id}
                                            className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <p className="break-words text-[14px] font-medium text-brand-navy">
                                                    {item.defenseLabel}
                                                </p>
                                                <p className="mt-0.5 break-words text-[12px] text-[#71809b]">
                                                    {item.fileName} ({item.fileSizeLabel}) · Diunggah {item.uploadedAt}
                                                </p>
                                            </div>
                                            <span
                                                className={`self-start rounded-full border px-2.5 py-0.5 text-[12px] font-semibold sm:self-center ${badge.className}`}
                                            >
                                                {badge.label}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </div>
                </section>
            </div>
        </MahasiswaLayout>
    );
}
