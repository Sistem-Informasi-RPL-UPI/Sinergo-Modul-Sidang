import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Calendar,
    CheckCircle2,
    Clock,
    MapPin,
    Scale,
} from 'lucide-react';
import DonutSummaryCard from '@/Components/Dosen/DonutSummaryCard';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type {
    KaprodiDashboardCharts,
    KaprodiPendingApproval,
    KaprodiScheduleItem,
    KaprodiSummary,
    SharedPageProps,
} from '@/types';

interface BerandaKaprodiProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    charts: KaprodiDashboardCharts;
    schedules: KaprodiScheduleItem[];
    pendingApprovals: KaprodiPendingApproval[];
}

const STAGE_BADGE_STYLES: Record<string, string> = {
    sempro: 'border border-sky-200 bg-sky-100 text-sky-800',
    kelayakan: 'border border-amber-200 bg-amber-100 text-amber-800',
    'sidang-akhir': 'border border-indigo-200 bg-indigo-100 text-indigo-800',
};

export default function Beranda({
    kaprodi,
    charts,
    schedules,
    pendingApprovals,
}: BerandaKaprodiProps) {
    return (
        <KaprodiLayout activeMenu="beranda" kaprodi={kaprodi} canvasClassName="bg-brand-canvas">
            <Head title="Beranda Kaprodi" />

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
                        <div className="max-w-[560px]">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-brand-gold-pill px-3 py-1.5 text-[10px] font-bold text-[#775400]">
                                <img
                                    src="/images/figma/icons/hero-badge.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <span>Portal Sidang Kaprodi</span>
                            </span>

                            <h1 className="mt-4 font-display text-[26px] font-normal leading-[1.2] tracking-[-0.03em] text-white sm:text-[32px]">
                                Selamat Datang di Beranda,
                                <span className="block font-bold text-brand-gold-pill">
                                    {kaprodi.firstName}!
                                </span>
                            </h1>

                            <p className="mt-3 max-w-[510px] text-[12px] leading-[1.6] text-white/75 sm:text-[13px]">
                                Verifikasi kelengkapan berkas mahasiswa, tetapkan dewan penguji dengan pemerataan beban, kelola jadwal paralel, serta sahkan kelulusan Yudisium &amp; SKL Prodi RPL.
                            </p>
                        </div>

                        <div className="relative mx-auto hidden h-[210px] w-[330px] shrink-0 xl:mx-0 xl:block">
                            <div
                                className="absolute left-[46px] top-[24px] h-[200px] w-[200px] rounded-full border border-white/20"
                                aria-hidden="true"
                            />
                            <img
                                src="/images/figma/hero-mascot.png"
                                alt="Maskot Portal Sidang Kaprodi"
                                className="relative z-10 ml-auto h-full w-auto object-contain drop-shadow-[0_14px_24px_rgba(0,0,0,0.22)]"
                            />
                        </div>
                    </div>
                </section>

                {/* Ringkasan Kaprodi */}
                <section aria-labelledby="kaprodi-summary-heading">
                    <div className="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2
                                id="kaprodi-summary-heading"
                                className="font-display text-[18px] font-bold text-brand-navy"
                            >
                                Ringkasan Operasional Prodi
                            </h2>
                            <p className="text-[12px] text-[#6f7a91]">
                                Pantau antrean verifikasi pendaftaran, plotting penguji, serta pemerataan beban uji tiap dosen.
                            </p>
                        </div>
                        <span className="inline-flex w-fit items-center rounded-full border border-[#d7e3fb] bg-white px-3 py-1 text-[11px] font-semibold text-brand-primary">
                            SEMESTER GANJIL 2025/2026
                        </span>
                    </div>

                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <DonutSummaryCard
                            title="Progres Verifikasi &amp; Plotting"
                            subtitle="Ringkasan kesiapan pendaftar lintas tahap menuju penjadwalan."
                            headerAction={
                                <Link
                                    href="/kaprodi/plotting"
                                    className="inline-flex items-center gap-1 rounded-lg border border-[#d6e4fb] bg-[#f4f8ff] px-2.5 py-1 text-[11px] font-semibold text-brand-primary transition hover:bg-[#e8f0ff]"
                                >
                                    <span>Semua Pendaftar</span>
                                    <ArrowRight className="h-3 w-3" />
                                </Link>
                            }
                            total={charts.plotting.totalSubmissions}
                            unitLabel="Pendaftar"
                            segments={charts.plotting.segments}
                            footerContent={
                                <div className="space-y-2">
                                    {charts.plotting.stages.map((stage) => {
                                        const isDone =
                                            stage.pendingVerificationCount === 0 &&
                                            stage.readyPlottingCount === 0;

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
                                                    {isDone ? (
                                                        <span className="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                            Siap jadwal
                                                        </span>
                                                    ) : (
                                                        <>
                                                            {stage.pendingVerificationCount > 0 && (
                                                                <span className="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                                                    {stage.pendingVerificationCount} verifikasi
                                                                </span>
                                                            )}
                                                            {stage.readyPlottingCount > 0 && (
                                                                <span className="rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[10px] font-semibold text-sky-800">
                                                                    {stage.readyPlottingCount} plotting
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

                        {/* Kartu Pemerataan Beban Menguji Dosen (COUNT) */}
                        <div className="flex min-w-0 flex-col justify-between rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6">
                            <div>
                                <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3.5">
                                    <div className="min-w-0">
                                        <h3 className="font-display text-[16px] font-bold text-brand-navy">
                                            Pemerataan Beban Penguji
                                        </h3>
                                        <p className="mt-0.5 text-[12px] text-[#71809b]">
                                            Akumulasi penugasan menguji tiap dosen agar distribusi sidang tetap seimbang.
                                        </p>
                                    </div>
                                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#eef3ff] text-brand-primary">
                                        <Scale className="h-4 w-4" />
                                    </div>
                                </div>

                                <div className="mt-4 space-y-3">
                                    {charts.lecturerLoads.map((lecturer) => {
                                        const widthPercent = Math.max(
                                            8,
                                            Math.round((lecturer.examinerCount / Math.max(1, charts.maxLoadCount)) * 100),
                                        );
                                        return (
                                            <div key={lecturer.nip} className="space-y-1">
                                                <div className="flex items-center justify-between gap-2 text-[12px]">
                                                    <span className="truncate font-semibold text-brand-navy">
                                                        {lecturer.name}
                                                    </span>
                                                    <span className="shrink-0 text-[11px] font-bold text-brand-primary">
                                                        {lecturer.examinerCount} ujian
                                                        <span className="font-normal text-[#71809b]">
                                                            {' '}· {lecturer.supervisorCount} bimb.
                                                        </span>
                                                    </span>
                                                </div>
                                                <div className="h-2.5 w-full overflow-hidden rounded-full bg-[#eef2fc]">
                                                    <div
                                                        className="h-full rounded-full bg-brand-primary transition-all"
                                                        style={{ width: `${lecturer.examinerCount === 0 ? 4 : widthPercent}%` }}
                                                    />
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>

                            <div className="mt-5 flex flex-col gap-2.5 border-t border-[#edf1fa] pt-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <span className="text-[11px] text-[#5c6a84]">
                                    Sistem mencegah dosen pembimbing dipilih sebagai penguji mahasiswa yang sama.
                                </span>
                                <Link
                                    href="/kaprodi/plotting"
                                    className="inline-flex min-h-[36px] w-fit shrink-0 items-center gap-1.5 rounded-[10px] bg-brand-navy px-3.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-brand-primary"
                                >
                                    <span>Atur Plotting</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Dua Kolom Bawah */}
                <section className="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    <div className="min-w-0 rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6 xl:col-span-7">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1fa] pb-4">
                            <div>
                                <h2 className="font-display text-[16px] font-bold text-brand-navy">
                                    Jadwal Sidang Paralel Terdekat
                                </h2>
                                <p className="mt-0.5 text-[12px] text-[#71809b]">
                                    Status publikasi jadwal ke Portal Mahasiswa &amp; Angkatan -1.
                                </p>
                            </div>
                            <Link
                                href="/kaprodi/jadwal"
                                className="inline-flex items-center gap-1 rounded-lg border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-primary transition hover:bg-[#e8f0ff]"
                            >
                                <span>Kelola Jadwal</span>
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <div className="mt-4 space-y-3.5">
                            {schedules.map((item) => (
                                <div
                                    key={item.id}
                                    className="rounded-[16px] border border-[#e6ecfa] bg-brand-card-soft p-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-[10px] font-bold ${
                                                    STAGE_BADGE_STYLES[item.stage] ??
                                                    'border border-brand-sky-border bg-[#eef3ff] text-brand-primary'
                                                }`}
                                            >
                                                {item.stageLabel}
                                            </span>
                                            {item.stage === 'sidang-akhir' ? (
                                                <span
                                                    className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${
                                                        item.isPublished
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : 'border-amber-200 bg-amber-50 text-amber-800'
                                                    }`}
                                                >
                                                    {item.isPublished ? (
                                                        <CheckCircle2 className="h-3 w-3" />
                                                    ) : (
                                                        <Clock className="h-3 w-3" />
                                                    )}
                                                    <span>{item.isPublished ? 'Dipublikasikan' : 'Draft'}</span>
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                    <Clock className="h-3 w-3" />
                                                    <span>Internal Prodi</span>
                                                </span>
                                            )}
                                        </div>
                                        <span className="text-[11px] font-semibold text-[#5c6a84]">
                                            NIM {item.nim}
                                        </span>
                                    </div>

                                    <p className="mt-2 text-[14px] font-bold text-brand-navy">
                                        {item.studentName}
                                    </p>
                                    <p className="mt-0.5 line-clamp-2 text-[12px] text-[#4f5d78]">
                                        {item.thesisTitle}
                                    </p>

                                    <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-[#e2e9f7] pt-3 text-[11px] text-[#5c6b88]">
                                        <span className="inline-flex items-center gap-1.5">
                                            <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                            {item.dateLabel} · {item.timeSlot}
                                        </span>
                                        <span className="inline-flex items-center gap-1.5">
                                            <MapPin className="h-3.5 w-3.5 text-brand-primary" />
                                            {item.roomName}
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="min-w-0 rounded-[20px] border border-[#e3eaf8] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6 xl:col-span-5">
                        <div className="border-b border-[#edf1fa] pb-4">
                            <h2 className="font-display text-[16px] font-bold text-brand-navy">
                                Antrean Persetujuan Kaprodi
                            </h2>
                            <p className="mt-0.5 text-[12px] text-[#71809b]">
                                Berkas pendaftar, plotting dewan penguji, jadwal paralel, serta pengesahan Yudisium.
                            </p>
                        </div>

                        <div className="mt-4 space-y-3">
                            {pendingApprovals.map((item) => (
                                <Link
                                    key={item.id}
                                    href={item.href}
                                    className="block rounded-[14px] border border-[#e7edf9] bg-white p-4 transition hover:border-brand-primary/40 hover:bg-[#f9fbff]"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="rounded-md bg-[#eef3ff] px-2 py-0.5 text-[10px] font-bold text-brand-primary">
                                            {item.category}
                                        </span>
                                        <span className="text-[11px] font-medium text-[#71809b]">
                                            NIM {item.nim}
                                        </span>
                                    </div>
                                    <p className="mt-2 text-[13px] font-bold text-brand-navy">
                                        {item.studentName}
                                    </p>
                                    <p className="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-[#6f7a91]">
                                        {item.summary}
                                    </p>
                                    <p className="mt-2.5 inline-flex items-center gap-1 text-[11px] font-bold text-brand-primary">
                                        <span>{item.actionLabel}</span>
                                        <ArrowRight className="h-3.5 w-3.5" />
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            </div>
        </KaprodiLayout>
    );
}
