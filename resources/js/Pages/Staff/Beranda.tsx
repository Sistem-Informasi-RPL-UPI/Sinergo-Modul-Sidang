import { Head, Link } from '@inertiajs/react';
import {
    Archive,
    ArrowRight,
    CheckCircle2,
    Clock,
    FileBadge,
    FileText,
    Printer,
} from 'lucide-react';
import StaffLayout from '@/Layouts/StaffLayout';
import type { OfficialLetterRecord, SharedPageProps, StaffSummary } from '@/types';

interface StaffBerandaProps extends SharedPageProps {
    staff: StaffSummary;
    summary: {
        pendingCandidates: number;
        draftCount: number;
        awaitingKaprodiCount: number;
        publishedCount: number;
        queueByType: Array<{
            letterType: string;
            label: string;
            count: number;
        }>;
        recentLetters: OfficialLetterRecord[];
    };
}

export default function StaffBeranda({ staff, summary }: StaffBerandaProps) {
    return (
        <StaffLayout activeMenu="beranda" staff={staff}>
            <Head title="Beranda Staff Kaprodi" />

            <div className="space-y-7 pt-2">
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
                                <span>Portal Staff Kaprodi</span>
                            </span>

                            <h1 className="mt-4 font-display text-[26px] font-normal leading-[1.2] tracking-[-0.03em] text-white sm:text-[32px]">
                                Selamat Datang di Beranda,
                                <span className="block font-bold text-brand-gold-pill">
                                    {staff.name}!
                                </span>
                            </h1>

                            <p className="mt-3 max-w-[510px] text-[12px] leading-[1.6] text-white/75 sm:text-[13px]">
                                Kelola penerbitan kolektif SK Pembimbing &amp; Surat Tugas Penguji pasca-plotting Kaprodi, cetak dokumen untuk tanda tangan basah, serta unggah PDF scan pengesahan.
                            </p>

                            <div className="mt-5 flex flex-wrap gap-3">
                                <Link
                                    href="/staff/surat"
                                    className="inline-flex min-h-[42px] items-center gap-2 rounded-xl bg-white px-4 py-2 text-[13px] font-bold text-brand-primary transition hover:bg-slate-100"
                                >
                                    <FileBadge className="h-4 w-4" />
                                    <span>Kelola SK &amp; Surat Tugas</span>
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                                <Link
                                    href="/staff/arsip"
                                    className="inline-flex min-h-[42px] items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-white/20"
                                >
                                    <Archive className="h-4 w-4" />
                                    <span>Arsip Jadwal &amp; Dokumen</span>
                                </Link>
                            </div>
                        </div>

                        <div className="relative mx-auto hidden h-[210px] w-[330px] shrink-0 xl:mx-0 xl:block">
                            <div
                                className="absolute left-[46px] top-[24px] h-[200px] w-[200px] rounded-full border border-white/20"
                                aria-hidden="true"
                            />
                            <img
                                src="/images/figma/hero-mascot.png"
                                alt="Maskot Portal Staff Kaprodi"
                                className="relative z-10 ml-auto h-full w-auto object-contain drop-shadow-[0_14px_24px_rgba(0,0,0,0.22)]"
                            />
                        </div>
                    </div>
                </section>

                {/* Ringkasan Statistik */}
                <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div className="rounded-[18px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between">
                            <p className="text-[12px] font-semibold text-[#5c6a84]">Antrean Belum Terbit</p>
                            <Clock className="h-5 w-5 text-amber-500" />
                        </div>
                        <p className="mt-3 font-display text-[28px] font-bold text-brand-navy">
                            {summary.pendingCandidates}
                        </p>
                        <p className="mt-1 text-[11px] text-[#6f7a91]">Mahasiswa siap dibuatkan SK / ST</p>
                    </div>

                    <div className="rounded-[18px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between">
                            <p className="text-[12px] font-semibold text-[#5c6a84]">Draft Siap Cetak</p>
                            <Printer className="h-5 w-5 text-brand-primary" />
                        </div>
                        <p className="mt-3 font-display text-[28px] font-bold text-brand-navy">
                            {summary.draftCount}
                        </p>
                        <p className="mt-1 text-[11px] text-[#6f7a91]">Menunggu TTD basah &amp; scan PDF</p>
                    </div>

                    <div className="rounded-[18px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between">
                            <p className="text-[12px] font-semibold text-[#5c6a84]">Menunggu Kaprodi</p>
                            <FileText className="h-5 w-5 text-indigo-600" />
                        </div>
                        <p className="mt-3 font-display text-[28px] font-bold text-brand-navy">
                            {summary.awaitingKaprodiCount}
                        </p>
                        <p className="mt-1 text-[11px] text-[#6f7a91]">PDF sudah diunggah ke sistem</p>
                    </div>

                    <div className="rounded-[18px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between">
                            <p className="text-[12px] font-semibold text-[#5c6a84]">Terbit ke Dosen</p>
                            <CheckCircle2 className="h-5 w-5 text-emerald-600" />
                        </div>
                        <p className="mt-3 font-display text-[28px] font-bold text-brand-navy">
                            {summary.publishedCount}
                        </p>
                        <p className="mt-1 text-[11px] text-[#6f7a91]">Resmi disahkan Kaprodi</p>
                    </div>
                </section>

                {/* Antrean Per Jenis Surat */}
                <section className="rounded-[20px] border border-brand-sky bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Antrean Persuratan Kolektif per Kategori
                            </h2>
                            <p className="text-[12px] text-[#6f7a91]">
                                Jumlah mahasiswa yang telah di-plotting Kaprodi dan belum masuk batch SK / Surat Tugas.
                            </p>
                        </div>
                        <Link
                            href="/staff/surat"
                            className="inline-flex items-center gap-1 text-[12px] font-semibold text-brand-primary hover:underline"
                        >
                            <span>Buat Batch Surat →</span>
                        </Link>
                    </div>

                    <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {summary.queueByType.map((q) => (
                            <Link
                                key={q.letterType}
                                href={`/staff/surat?type=${q.letterType}`}
                                className="flex items-center justify-between rounded-[14px] border border-[#dce6fb] bg-[#f8faff] px-4 py-3.5 transition hover:border-brand-primary"
                            >
                                <span className="text-[12px] font-bold text-brand-navy">{q.label}</span>
                                <span
                                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                        q.count > 0
                                            ? 'bg-amber-100 text-amber-800'
                                            : 'bg-emerald-100 text-emerald-700'
                                    }`}
                                >
                                    {q.count}
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>

                {/* Riwayat Terbaru */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.04)]">
                    <div className="flex items-center justify-between px-6 py-4">
                        <h2 className="font-display text-[16px] font-bold text-brand-navy">
                            Batch Surat Terbaru
                        </h2>
                        <Link
                            href="/staff/surat"
                            className="text-[12px] font-semibold text-brand-primary hover:underline"
                        >
                            Lihat Semua →
                        </Link>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Jenis &amp; Nomor Surat</th>
                                    <th className="px-4 py-3.5">Periode</th>
                                    <th className="px-4 py-3.5">Jumlah Mahasiswa</th>
                                    <th className="px-6 py-3.5">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#edf2fc] text-[13px]">
                                {summary.recentLetters.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="px-6 py-8 text-center text-[#6f7a91]">
                                            Belum ada batch surat yang dibuat. Mulai buat batch surat di menu SK &amp; Surat Tugas.
                                        </td>
                                    </tr>
                                ) : (
                                    summary.recentLetters.map((item) => (
                                        <tr key={item.id} className="hover:bg-[#f8faff]">
                                            <td className="px-6 py-3.5">
                                                <p className="font-bold text-brand-navy">{item.letterTypeLabel}</p>
                                                <p className="text-[11px] text-[#5c6a84]">{item.letterNumber}</p>
                                            </td>
                                            <td className="px-4 py-3.5 text-[#354666]">{item.periodLabel}</td>
                                            <td className="px-4 py-3.5 font-semibold text-brand-navy">
                                                {item.studentCount} mahasiswa
                                            </td>
                                            <td className="px-6 py-3.5">
                                                <span
                                                    className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        item.status === 'published'
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : item.status === 'awaiting_kaprodi'
                                                              ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                                              : 'border-amber-200 bg-amber-50 text-amber-800'
                                                    }`}
                                                >
                                                    {item.statusLabel}
                                                </span>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </StaffLayout>
    );
}
