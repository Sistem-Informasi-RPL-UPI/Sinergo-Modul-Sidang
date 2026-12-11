import { Head } from '@inertiajs/react';
import { CalendarX2, CheckCircle2, FileText } from 'lucide-react';
import { useState } from 'react';
import ResumeUploadModal from '@/Components/ResumeUploadModal';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type {
    DefenseScheduleGroup,
    DefenseScheduleItem,
    ResumeProgressSummary,
    ResumeVerificationStatus,
    SharedPageProps,
    StudentSummary,
} from '@/types';

interface JadwalSidangProps extends SharedPageProps {
    student: StudentSummary;
    scheduleGroups: DefenseScheduleGroup[];
    resumeProgress: ResumeProgressSummary;
    audienceRules: string[];
}

const RESUME_ACTION_BADGE: Record<
    ResumeVerificationStatus,
    { label: string; className: string }
> = {
    none: {
        label: 'Kirim Resume',
        className: 'border-brand-primary/25 bg-white text-brand-primary hover:bg-brand-primary hover:text-white',
    },
    pending: {
        label: 'Menunggu Verifikasi',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    approved: {
        label: 'Resume Sah',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    rejected: {
        label: 'Perlu Diperbaiki · Kirim Ulang',
        className: 'border-rose-200 bg-rose-50 text-rose-700',
    },
};

export default function JadwalSidang({
    student,
    scheduleGroups,
    resumeProgress,
    audienceRules,
    flash,
}: JadwalSidangProps) {
    const [selectedSession, setSelectedSession] = useState<DefenseScheduleItem | null>(null);
    const isResumeComplete = resumeProgress.isRequirementMet;
    const resumeItems = resumeProgress.items ?? [];

    return (
        <MahasiswaLayout activeMenu="jadwal" student={student} canvasClassName="bg-white">
            <Head title="Jadwal Sidang Akhir" />

            <div className="space-y-8">
                {/* Header */}
                <header className="border-b border-brand-sky-border pb-6 pt-2">
                    <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                        Jadwal Sidang Akhir
                    </h1>
                    <p className="mt-2 flex items-center gap-2 text-[15px] text-[#454555] sm:text-[16px]">
                        <img
                            src="/images/figma/icons/eye.svg"
                            alt=""
                            className="shrink-0"
                        />
                        <span>Sidang ini terbuka untuk ditonton</span>
                    </p>
                </header>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {/* Grid 12 kolom (8 daftar jadwal + 4 tata tertib) */}
                <div className="grid grid-cols-1 gap-8 xl:grid-cols-12">
                    <div className="min-w-0 space-y-8 xl:col-span-8">
                        {resumeItems.length > 0 && (
                            <section className="rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-5 shadow-[0_4px_6px_rgba(1,1,183,0.04)] sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-brand-sky-border pb-3">
                                    <div className="flex items-center gap-2">
                                        <FileText className="h-5 w-5 shrink-0 text-brand-primary" />
                                        <h2 className="font-display text-[18px] font-medium text-brand-primary">
                                            Riwayat Resume Kehadiran Anda
                                        </h2>
                                    </div>
                                    <span className="inline-flex items-center rounded-full border border-brand-sky-border bg-white px-3 py-1 text-[12px] font-semibold text-brand-primary">
                                        {resumeProgress.approvedCount}/{resumeProgress.requiredCount} Resume Sah
                                    </span>
                                </div>

                                <ul className="mt-4 space-y-3">
                                    {resumeItems.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex flex-col gap-2 rounded-[8px] border border-brand-sky bg-white p-3.5 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0 space-y-1">
                                                <p className="truncate text-[14px] font-semibold text-brand-navy">
                                                    {item.defenseLabel}
                                                </p>
                                                <p className="text-[12px] text-[#454555]">
                                                    {item.fileName} ({item.fileSizeLabel}) · {item.uploadedAt}
                                                </p>
                                            </div>
                                            <span className="w-fit shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">
                                                {item.status === 'approved'
                                                    ? 'Resume Sah'
                                                    : item.status === 'pending'
                                                      ? 'Menunggu Verifikasi'
                                                      : 'Perlu Perbaikan'}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {scheduleGroups.length === 0 ? (
                            <section className="rounded-[12px] border border-brand-sky-border bg-brand-card p-6 text-center shadow-[0_4px_6px_rgba(1,1,183,0.06)] sm:p-8">
                                <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-brand-primary shadow-2xs">
                                    <CalendarX2 className="h-6 w-6" />
                                </div>
                                <h2 className="mt-4 font-display text-[20px] font-semibold text-brand-primary">
                                    Belum Ada Jadwal Sidang Terpublikasi
                                </h2>
                                <p className="mx-auto mt-2 max-w-xl text-[14px] leading-relaxed text-[#454555]">
                                    Program Studi belum mempublikasikan jadwal sidang akhir RPL terbaru di
                                    sistem. Silakan pantau halaman ini secara berkala untuk melihat jadwal
                                    sidang terbuka berikutnya.
                                </p>

                                <div className="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                                    <a
                                        href="/mahasiswa/resume-kehadiran/template"
                                        className="inline-flex w-full items-center justify-center gap-2 rounded-[8px] border border-brand-sky-border bg-white px-5 py-2.5 text-[14px] font-medium text-brand-primary shadow-2xs transition hover:bg-slate-50 sm:w-auto"
                                    >
                                        <span>Unduh Template Resume</span>
                                    </a>
                                </div>
                            </section>
                        ) : (
                            scheduleGroups.map((group) => (
                            <section key={group.dateLabel} className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-[8px] bg-brand-sky px-4 py-2">
                                    <div className="flex items-center gap-2">
                                        <img
                                            src="/images/figma/icons/calendar.svg"
                                            alt=""
                                            className="shrink-0"
                                        />
                                        <h2 className="font-display text-[18px] font-medium leading-snug text-brand-navy sm:text-[20px]">
                                            {group.dateLabel}
                                        </h2>
                                    </div>
                                    <span className="text-[13px] font-medium text-brand-navy">
                                        {group.sessionCountLabel}
                                    </span>
                                </div>

                                <div className="space-y-4">
                                    {group.sessions.map((session) => {
                                        const isOwnSchedule = session.nim === student.nim;
                                        const statusKey: ResumeVerificationStatus =
                                            session.resumeStatus ?? 'none';
                                        const statusBadge = session.resumeDeadlinePassed
                                            ? {
                                                  label: 'Batas 2×24 Jam Lewat',
                                                  className:
                                                      'border-slate-200 bg-slate-100 text-slate-600',
                                              }
                                            : RESUME_ACTION_BADGE[statusKey];

                                        return (
                                            <article
                                                key={session.id}
                                                className="flex flex-col gap-4 rounded-[12px] border border-brand-sky bg-brand-card p-5 shadow-[0_4px_6px_rgba(1,1,183,0.06)] sm:p-6"
                                            >
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div className="flex flex-col items-start gap-2">
                                                        {isResumeComplete || isOwnSchedule ? (
                                                            <div>
                                                                <p className="text-[13px] font-medium text-brand-primary">
                                                                    NIM {session.nim}
                                                                </p>
                                                                <h3 className="mt-1 font-display text-[20px] font-medium leading-tight text-brand-primary">
                                                                    {session.studentName}
                                                                </h3>
                                                            </div>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                onClick={() => setSelectedSession(session)}
                                                                className="group text-left focus:outline-none"
                                                            >
                                                                <p className="text-[13px] font-medium text-brand-primary group-hover:underline">
                                                                    NIM {session.nim}
                                                                </p>
                                                                <h3 className="mt-1 font-display text-[20px] font-medium leading-tight text-brand-primary group-hover:underline">
                                                                    {session.studentName}
                                                                </h3>
                                                            </button>
                                                        )}

                                                        {isOwnSchedule ? (
                                                            <span className="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-[11px] font-semibold text-indigo-700">
                                                                Jadwal Saya
                                                            </span>
                                                        ) : isResumeComplete ? (
                                                            statusKey === 'approved' && (
                                                                <span className="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">
                                                                    Resume Sah
                                                                </span>
                                                            )
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                onClick={() => setSelectedSession(session)}
                                                                className={`inline-flex items-center rounded-full border px-3 py-1 text-[11px] font-semibold transition ${statusBadge.className}`}
                                                            >
                                                                {statusBadge.label}
                                                            </button>
                                                        )}
                                                    </div>

                                                    <div className="flex flex-wrap items-center gap-2.5 rounded-[8px] border border-brand-sky bg-brand-card-soft px-3.5 py-1.5 text-[13px] font-medium text-brand-navy sm:gap-4 sm:px-4">
                                                        <span className="inline-flex items-center gap-1.5">
                                                            <img
                                                                src="/images/figma/icons/clock.svg"
                                                                alt=""
                                                                className="shrink-0"
                                                            />
                                                            <span>{session.timeSlot}</span>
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
                                                            <span>{session.roomName}</span>
                                                        </span>
                                                    </div>
                                                </div>

                                                <div className="rounded-[8px] border border-[#8fcef3]/60 bg-brand-card-soft px-4 py-2.5">
                                                    <p className="text-[13px] font-medium text-brand-navy">
                                                        Judul Skripsi
                                                    </p>
                                                    <p className="mt-1 text-[15px] font-medium leading-relaxed text-brand-navy sm:text-[16px]">
                                                        &ldquo;{session.thesisTitle}&rdquo;
                                                    </p>
                                                </div>

                                                <div className="grid grid-cols-1 gap-4 pt-1 sm:grid-cols-2">
                                                    <div>
                                                        <h4 className="text-[13px] font-bold text-brand-navy">
                                                            Dosen Pembimbing
                                                        </h4>
                                                        <ul className="mt-1.5 space-y-1 text-[13px] text-[#161c22]">
                                                            {session.supervisors.map((name, idx) => (
                                                                <li key={`${session.id}-sup-${idx}`}>
                                                                    <span className="text-brand-navy">
                                                                        Pembimbing {idx + 1}:{' '}
                                                                    </span>
                                                                    <span>{name}</span>
                                                                </li>
                                                            ))}
                                                        </ul>
                                                    </div>

                                                    <div>
                                                        <h4 className="text-[13px] font-bold text-brand-navy">
                                                            Tim Penguji
                                                        </h4>
                                                        <ul className="mt-1.5 space-y-1 text-[13px] text-[#161c22]">
                                                            {session.examiners.map((name, idx) => (
                                                                <li key={`${session.id}-ex-${idx}`}>
                                                                    <span className="text-brand-navy">
                                                                        Penguji {idx + 1}:{' '}
                                                                    </span>
                                                                    <span>{name}</span>
                                                                </li>
                                                            ))}
                                                        </ul>
                                                    </div>
                                                </div>
                                            </article>
                                        );
                                    })}
                                </div>
                            </section>
                        ))
                        )}
                    </div>

                    {/* Panel Samping Tata Tertib Penonton */}
                    <aside className="xl:col-span-4">
                        <div className="rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-[0_4px_6px_rgba(1,1,183,0.06)] xl:sticky xl:top-6">
                            <div className="flex items-center gap-2 border-b border-brand-sky-border pb-3">
                                <img
                                    src="/images/figma/icons/rules.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <h2 className="font-display text-[20px] font-medium text-brand-primary">
                                    Tata Tertib Penonton
                                </h2>
                            </div>

                            <ol className="mt-4 space-y-3 text-[15px] leading-relaxed text-[#161c22]">
                                {audienceRules.map((rule, index) => (
                                    <li
                                        key={index}
                                        className={`flex items-start gap-2 ${
                                            index > 0 ? 'border-t border-brand-sky-border pt-3' : ''
                                        }`}
                                    >
                                        <span className="font-semibold text-brand-primary">
                                            {index + 1}.
                                        </span>
                                        <span>{rule}</span>
                                    </li>
                                ))}
                            </ol>

                            <div className="mt-5 flex items-start gap-2.5 rounded-[8px] bg-brand-sky-border/40 p-4 text-[13px] leading-relaxed text-brand-primary">
                                <img
                                    src="/images/figma/icons/info.svg"
                                    alt=""
                                    className="mt-0.5 shrink-0"
                                />
                                <p>
                                    {isResumeComplete
                                        ? 'Syarat 2/2 resume kehadiran sidang telah terpenuhi. Anda sudah dapat mendaftar Seminar Proposal.'
                                        : 'Klik nama atau NIM mahasiswa untuk mengirim resume sidang'}
                                </p>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

            <ResumeUploadModal
                session={selectedSession}
                onClose={() => setSelectedSession(null)}
            />
        </MahasiswaLayout>
    );
}
