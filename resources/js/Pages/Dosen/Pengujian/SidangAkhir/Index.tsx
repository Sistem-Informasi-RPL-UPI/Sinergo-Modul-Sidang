import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    ClipboardEdit,
    Clock,
    Eye,
    FileCheck2,
    Info,
    MapPin,
    Search,
    Users,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AssignmentStatusBadge from '@/Components/Dosen/AssignmentStatusBadge';
import DosenLayout from '@/Layouts/DosenLayout';
import type {
    DosenSidangAkhirAssignment,
    LecturerSummary,
    SharedPageProps,
} from '@/types';

interface SidangAkhirIndexProps extends SharedPageProps {
    lecturer: LecturerSummary;
    assignments: DosenSidangAkhirAssignment[];
    search: string;
    isEmptyState: boolean;
}

export default function Index({
    lecturer,
    assignments,
    search,
    isEmptyState,
}: SidangAkhirIndexProps) {
    const [query, setQuery] = useState(search);

    const handleSearch = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.get(
            '/dosen/pengujian/sidang-akhir',
            query.trim() !== '' ? { q: query.trim() } : {},
            { preserveState: true, replace: true },
        );
    };

    const resolveAction = (status: DosenSidangAkhirAssignment['status']) => {
        if (status === 'pending') {
            return {
                label: 'Nilai Sidang',
                Icon: ClipboardEdit,
                className: 'bg-brand-navy text-white hover:bg-brand-primary',
            };
        }

        if (status === 'awaiting_revision') {
            return {
                label: 'Verifikasi Revisi',
                Icon: FileCheck2,
                className: 'bg-brand-primary text-white hover:bg-brand-sidebar',
            };
        }

        return {
            label: 'Lihat Penilaian',
            Icon: Eye,
            className: 'border border-[#cfdcf4] bg-white text-brand-navy hover:bg-[#f4f7ff]',
        };
    };

    return (
        <DosenLayout activeMenu="pengujian" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title="Pengujian Sidang Akhir" />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/dosen/beranda"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Pengujian Sidang Akhir
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Kelola penugasan dewan penguji ujian tugas akhir mahasiswa: Seminar Proposal, Sidang Kelayakan, dan Sidang Akhir.
                    </p>
                </div>

                <hr className="border-[#dce4f5]" />

                {isEmptyState ? (
                    <div className="rounded-[20px] border border-[#dce4f5] bg-white p-10 text-center shadow-[0_6px_18px_rgba(11,42,76,0.04)]">
                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef3ff] text-brand-primary">
                            <Users className="h-6 w-6" />
                        </div>
                        <p className="mt-4 text-[14px] font-semibold text-brand-navy">
                            Kaprodi belum menugaskan Anda sebagai dewan penguji ujian tugas akhir pada periode ini.
                        </p>
                        <Link
                            href="/dosen/pengujian/sidang-akhir"
                            className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-brand-navy px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-primary"
                        >
                            Tampilkan Penugasan Sampel
                        </Link>
                    </div>
                ) : (
                    <>
                        <form
                            onSubmit={handleSearch}
                            className="flex flex-col gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff]/70 p-3.5 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="flex items-center gap-2 px-1 text-[12px] font-bold tracking-wide text-brand-navy">
                                <Calendar className="h-4 w-4 text-brand-primary" />
                                <span>SEMESTER GANJIL 2025/2026</span>
                            </div>

                            <div className="relative w-full sm:max-w-[340px]">
                                <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7e8ca6]" />
                                <input
                                    type="search"
                                    value={query}
                                    onChange={(e) => setQuery(e.target.value)}
                                    placeholder="Cari nama mahasiswa atau NIM..."
                                    className="w-full rounded-full border border-[#c8daf8] bg-white py-2 pl-10 pr-4 text-[12px] text-brand-navy placeholder:text-[#8b98b1] focus:border-brand-primary focus:outline-none"
                                />
                            </div>
                        </form>

                        <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.05)]">
                            <div className="flex flex-col gap-2 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div>
                                    <h2 className="font-display text-[17px] font-bold text-brand-primary">
                                        Daftar Pengujian Sidang Akhir
                                    </h2>
                                    <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                                        Mencakup informasi ruang/jadwal sidang, rubrik penguji 60% terintegrasi pembimbing 40%, serta verifikasi revisi akhir pra-Yudisium.
                                    </p>
                                </div>
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-navy">
                                    <Info className="h-3.5 w-3.5 text-brand-primary" />
                                    <span>{assignments.length} Penugasan Aktif</span>
                                </span>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[820px] text-left">
                                    <thead>
                                        <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                            <th className="px-6 py-3.5">Mahasiswa</th>
                                            <th className="px-4 py-3.5">Judul Skripsi</th>
                                            <th className="px-4 py-3.5">Jadwal &amp; Ruang</th>
                                            <th className="px-4 py-3.5">Status</th>
                                            <th className="px-6 py-3.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                        {assignments.length === 0 ? (
                                            <tr>
                                                <td colSpan={5} className="px-6 py-10 text-center text-[#6f7a91]">
                                                    Tidak ada data pengujian Sidang Akhir yang cocok dengan pencarian &ldquo;{search}&rdquo;.
                                                </td>
                                            </tr>
                                        ) : (
                                            assignments.map((item) => {
                                                const action = resolveAction(item.status);
                                                const ActionIcon = action.Icon;
                                                return (
                                                    <tr key={item.nim} className="transition hover:bg-[#f7faff]">
                                                        <td className="px-6 py-4 align-top">
                                                            <p className="font-bold text-brand-navy">
                                                                {item.studentName}
                                                            </p>
                                                            <p className="mt-0.5 text-[11px] text-[#6f7a91]">
                                                                NIM {item.nim}
                                                            </p>
                                                        </td>
                                                        <td className="max-w-[280px] px-4 py-4 align-top">
                                                            <p className="font-semibold leading-snug text-[#14213d]">
                                                                {item.thesisTitle}
                                                            </p>
                                                            <p className="mt-1 text-[11px] text-[#6f7a91]">
                                                                Bidang: {item.researchField}
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-4 align-top text-[11px] text-[#415172]">
                                                            <p className="font-bold text-brand-navy">
                                                                {item.schedule.dateLabel}
                                                            </p>
                                                            <p className="mt-0.5 flex items-center gap-1">
                                                                <Clock className="h-3 w-3 text-brand-primary" />
                                                                <span>{item.schedule.timeSlot}</span>
                                                            </p>
                                                            <p className="mt-0.5 flex items-center gap-1">
                                                                <MapPin className="h-3 w-3 text-brand-primary" />
                                                                <span>{item.schedule.roomName}</span>
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-4 align-top">
                                                            <AssignmentStatusBadge status={item.status} />
                                                        </td>
                                                        <td className="px-6 py-4 text-right align-top whitespace-nowrap">
                                                            <Link
                                                                href={`/dosen/pengujian/sidang-akhir/${item.nim}`}
                                                                className={`inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3.5 py-2 text-[11px] font-semibold transition ${action.className}`}
                                                            >
                                                                <ActionIcon className="h-3.5 w-3.5" />
                                                                <span>{action.label}</span>
                                                            </Link>
                                                        </td>
                                                    </tr>
                                                );
                                            })
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </>
                )}
            </div>
        </DosenLayout>
    );
}
