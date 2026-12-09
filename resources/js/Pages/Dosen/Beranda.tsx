import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Calendar,
    MapPin,
} from 'lucide-react';
import DonutSummaryCard from '@/Components/Dosen/DonutSummaryCard';
import DosenLayout from '@/Layouts/DosenLayout';
import type {
    DosenBerandaCharts,
    DosenPendingAction,
    DosenUpcomingDefense,
    LecturerSummary,
    SharedPageProps,
} from '@/types';

interface BerandaDosenProps extends SharedPageProps {
    lecturer: LecturerSummary;
    charts: DosenBerandaCharts;
    upcomingDefenses: DosenUpcomingDefense[];
    pendingActions: DosenPendingAction[];
}

const DEFENSE_STATUS_BADGES = {
    pending: {
        label: 'Belum Dinilai',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    awaiting_revision: {
        label: 'Verifikasi Revisi',
        className: 'border-sky-200 bg-sky-50 text-sky-800',
    },
    completed: {
        label: 'Selesai',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
} as const;

const DEFENSE_STAGE_BADGES: Record<DosenUpcomingDefense['stage'], string> = {
    'Seminar Proposal': 'border border-sky-200 bg-sky-100 text-sky-800',
    'Sidang Kelayakan': 'border border-amber-200 bg-amber-100 text-amber-800',
    'Sidang Akhir': 'border border-indigo-200 bg-indigo-100 text-indigo-800',
};

export default function Beranda({
    lecturer,
    charts,
    upcomingDefenses,
    pendingActions,
}: BerandaDosenProps) {
    return (
        <DosenLayout activeMenu="beranda" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title="Beranda Dosen" />

            <div className="space-y-8">
                {/* Hero Banner */}
                <section
                    className="relative overflow-hidden rounded-[24px] px-6 py-8 shadow-[0_18px_36px_rgba(3,0,183,0.13)] sm:px-10 sm:py-11 xl:min-h-[270px]"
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
                                <span>Portal Sidang Dosen</span>
                            </span>

                            <h1 className="mt-4 font-display text-[26px] font-normal leading-[1.2] tracking-[-0.03em] text-white sm:text-[32px]">
                                Selamat Datang di Beranda,
                                <span className="block font-bold text-brand-gold-pill">
                                    {lecturer.firstName}!
                                </span>
                            </h1>

                            <p className="mt-3 max-w-[490px] text-[12px] leading-[1.6] text-white/75 sm:text-[13px]">
                                Pantau penugasan bimbingan, pengujian sidang, verifikasi revisi naskah, serta agenda akademik Program Studi RPL.
                            </p>
                        </div>

                        <div className="relative mx-auto hidden h-[210px] w-[330px] shrink-0 xl:mx-0 xl:block">
                            <div
                                className="absolute left-[46px] top-[24px] h-[200px] w-[200px] rounded-full border border-white/20"
                                aria-hidden="true"
                            />
                            <img
                                src="/images/figma/hero-mascot.png"
                                alt="Maskot Portal Sidang Dosen"
                                className="relative z-10 ml-auto h-full w-auto object-contain drop-shadow-[0_14px_24px_rgba(0,0,0,0.22)]"
                            />
                        </div>
                    </div>
                </section>

                {/* Ringkasan Tugas Aktif */}
                <section aria-labelledby="ringkasan-tugas-heading">
                    <div className="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2
                                id="ringkasan-tugas-heading"
                                className="font-display text-[18px] font-bold text-brand-navy"
                            >
                                Ringkasan Tugas Aktif
                            </h2>
                            <p className="text-[12px] text-[#6f7a91]">
                                Prioritas pengesahan logbook bimbingan, penilaian sidang, dan verifikasi revisi mahasiswa.
                            </p>
                        </div>
                        <span className="inline-flex w-fit items-center rounded-full border border-[#d7e3fb] bg-white px-3 py-1 text-[11px] font-semibold text-brand-primary">
                            SEMESTER GANJIL 2025/2026
                        </span>
                    </div>

                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <DonutSummaryCard
                            title="Progres Pembimbingan"
                            subtitle="Ringkasan status pengesahan logbook dan penilaian pembimbing."
                            headerAction={
                                <Link
                                    href="/dosen/bimbingan"
                                    className="inline-flex items-center gap-1 rounded-lg border border-[#d6e4fb] bg-[#f4f8ff] px-2.5 py-1 text-[11px] font-semibold text-brand-primary transition hover:bg-[#e8f0ff]"
                                >
                                    <span>Lihat Semua</span>
                                    <ArrowRight className="h-3 w-3" />
                                </Link>
                            }
                            total={charts.bimbingan.totalStudents}
                            unitLabel="Mahasiswa"
                            segments={charts.bimbingan.segments}
                            footerContent={
                                <div className="space-y-2">
                                    {charts.bimbingan.students.map((student) => {
                                        const isDone = student.hasEvaluation;
                                        const hasPendingLogs = student.pendingCount > 0;

                                        return (
                                            <Link
                                                key={student.nim}
                                                href={student.href}
                                                className="group flex min-h-[40px] flex-wrap items-center justify-between gap-2 rounded-xl border border-[#e5ecf9] bg-[#f8faff] px-3.5 py-2 transition hover:border-brand-primary/40 hover:bg-[#eff4ff]"
                                            >
                                                <div className="flex items-center gap-2 min-w-0">
                                                    <span className="truncate text-[12px] font-bold text-brand-navy">
                                                        {student.studentName}
                                                    </span>
                                                    <span className="shrink-0 text-[11px] text-[#71809b]">
                                                        ({student.approvedCount}/{student.requiredSessions} sesi)
                                                    </span>
                                                </div>

                                                <div className="flex shrink-0 items-center gap-1.5">
                                                    {hasPendingLogs ? (
                                                        <span className="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                            {student.pendingCount} perlu sah
                                                        </span>
                                                    ) : isDone ? (
                                                        <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                            Nilai selesai
                                                        </span>
                                                    ) : (
                                                        <span className="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[10px] font-semibold text-sky-800">
                                                            Siap dinilai
                                                        </span>
                                                    )}
                                                    <ArrowRight className="h-3.5 w-3.5 text-[#8b98b1] transition group-hover:translate-x-0.5 group-hover:text-brand-primary" />
                                                </div>
                                            </Link>
                                        );
                                    })}
                                </div>
                            }
                        />

                        <DonutSummaryCard
                            title="Progres Pengujian"
                            subtitle="Ringkasan status penilaian dan verifikasi revisi lintas tahap sidang."
                            total={charts.pengujian.totalAssignments}
                            unitLabel="Penugasan"
                            segments={charts.pengujian.segments}
                            footerContent={
                                <div className="space-y-2">
                                    {charts.pengujian.stages.map((stage) => {
                                        const isAllDone =
                                            stage.pendingCount === 0 && stage.revisionCount === 0;

                                        return (
                                            <Link
                                                key={stage.key}
                                                href={stage.href}
                                                className="group flex min-h-[40px] flex-wrap items-center justify-between gap-2 rounded-xl border border-[#e5ecf9] bg-[#f8faff] px-3.5 py-2 transition hover:border-brand-primary/40 hover:bg-[#eff4ff]"
                                            >
                                                <div className="flex items-center gap-2">
                                                    <span className="text-[12px] font-bold text-brand-navy">
                                                        {stage.label}
                                                    </span>
                                                    <span className="text-[11px] text-[#71809b]">
                                                        ({stage.total})
                                                    </span>
                                                </div>

                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    {isAllDone ? (
                                                        <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                            Semua selesai
                                                        </span>
                                                    ) : (
                                                        <>
                                                            {stage.pendingCount > 0 && (
                                                                <span className="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                                    {stage.pendingCount} belum dinilai
                                                                </span>
                                                            )}
                                                            {stage.revisionCount > 0 && (
                                                                <span className="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[10px] font-semibold text-sky-800">
                                                                    {stage.revisionCount} revisi
                                                                </span>
                                                            )}
                                                        </>
                                                    )}
                                                    <ArrowRight className="h-3.5 w-3.5 text-[#8b98b1] transition group-hover:translate-x-0.5 group-hover:text-brand-primary" />
                                                </div>
                                            </Link>
                                        );
                                    })}
                                </div>
                            }
                        />
                    </div>
                </section>

                {/* Dua Kolom: Jadwal Sidang Terdekat & Antrean Tindak Lanjut */}
                <section className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    {/* Jadwal Sidang Terdekat */}
                    <div className="min-w-0 rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6 xl:col-span-7">
                        <div className="flex items-center justify-between gap-3 border-b border-[#edf1fa] pb-4">
                            <div>
                                <h2 className="font-display text-[16px] font-bold text-brand-navy">
                                    Jadwal Sidang Terdekat
                                </h2>
                                <p className="mt-0.5 text-[12px] text-[#71809b]">
                                    Agenda Seminar Proposal, Sidang Kelayakan, dan Sidang Akhir dengan penugasan Anda sebagai penguji.
                                </p>
                            </div>
                        </div>

                        <div className="mt-4 space-y-3.5">
                            {upcomingDefenses.length === 0 ? (
                                <div className="rounded-[16px] border border-dashed border-[#d7e2fa] bg-brand-card-soft px-4 py-8 text-center text-[12px] text-[#6d7b96]">
                                    Belum ada agenda Seminar Proposal, Sidang Kelayakan, atau Sidang Akhir yang dijadwalkan untuk Anda saat ini.
                                </div>
                            ) : upcomingDefenses.map((item) => {
                                const badge = DEFENSE_STATUS_BADGES[item.status];
                                const stageBadgeClass =
                                    DEFENSE_STAGE_BADGES[item.stage] ??
                                    'border border-slate-200 bg-slate-100 text-slate-700';
                                return (
                                    <div
                                        key={item.id}
                                        className="rounded-[16px] border border-[#e6ecfa] bg-brand-card-soft p-4 transition hover:border-brand-sky-border"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className={`rounded-full px-2.5 py-0.5 text-[10px] font-bold ${stageBadgeClass}`}>
                                                    {item.stage}
                                                </span>
                                                <span className={`rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${badge.className}`}>
                                                    {badge.label}
                                                </span>
                                            </div>
                                            <span className="text-[11px] font-semibold text-[#5b6987]">
                                                {item.roleInDefense}
                                            </span>
                                        </div>

                                        <p className="mt-2.5 text-[14px] font-bold text-brand-navy">
                                            {item.studentName}{' '}
                                            <span className="font-medium text-[#71809b]">
                                                (NIM {item.nim})
                                            </span>
                                        </p>
                                        <p className="mt-1 line-clamp-2 text-[12px] leading-relaxed text-[#4f5d78]">
                                            {item.thesisTitle}
                                        </p>

                                        <div className="mt-3 flex flex-col gap-2 border-t border-[#e2e9f7] pt-3 sm:flex-row sm:items-center sm:justify-between">
                                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-[#5c6b88]">
                                                <span className="inline-flex items-center gap-1.5">
                                                    <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                                    {item.dateLabel} · {item.timeSlot}
                                                </span>
                                                <span className="inline-flex items-center gap-1.5">
                                                    <MapPin className="h-3.5 w-3.5 text-brand-primary" />
                                                    {item.roomName}
                                                </span>
                                            </div>

                                            <Link
                                                href={item.href}
                                                className="inline-flex min-h-[36px] shrink-0 items-center justify-center gap-1.5 rounded-[10px] bg-brand-navy px-3.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-brand-primary"
                                            >
                                                <span>Buka Detail</span>
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Antrean Tindak Lanjut */}
                    <div className="min-w-0 rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6 xl:col-span-5">
                        <div className="border-b border-[#edf1fa] pb-4">
                            <h2 className="font-display text-[16px] font-bold text-brand-navy">
                                Antrean Tindak Lanjut
                            </h2>
                            <p className="mt-0.5 text-[12px] text-[#71809b]">
                                Pengesahan logbook, desk evaluation, dan persetujuan berkas revisi.
                            </p>
                        </div>

                        <div className="mt-4 space-y-3">
                            {pendingActions.length === 0 ? (
                                <div className="rounded-[14px] border border-dashed border-[#d7e3fb] bg-[#f8faff] p-6 text-center text-[12px] text-[#71809b]">
                                    Semua penugasan bimbingan dan pengujian telah diselesaikan.
                                </div>
                            ) : (
                                pendingActions.map((action) => (
                                    <Link
                                        key={action.id}
                                        href={action.href}
                                        className="block rounded-[14px] border border-[#e7edf9] bg-white p-4 transition hover:border-brand-primary/40 hover:bg-[#f9fbff]"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="rounded-md bg-[#eef3ff] px-2 py-0.5 text-[10px] font-bold text-brand-primary">
                                                {action.category}
                                            </span>
                                            <span className="text-[11px] font-medium text-[#71809b]">
                                                NIM {action.nim}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-[13px] font-bold text-brand-navy">
                                            {action.studentName}
                                        </p>
                                        <p className="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-[#6f7a91]">
                                            {action.summary}
                                        </p>
                                        <p className="mt-2.5 inline-flex items-center gap-1 text-[11px] font-bold text-brand-primary">
                                            <span>{action.actionLabel}</span>
                                            <ArrowRight className="h-3.5 w-3.5" />
                                        </p>
                                    </Link>
                                ))
                            )}
                        </div>
                    </div>
                </section>
            </div>
        </DosenLayout>
    );
}
