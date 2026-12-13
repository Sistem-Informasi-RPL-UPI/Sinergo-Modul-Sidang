import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    CheckCircle2,
    Clock,
    Eye,
    FileCheck,
    Info,
    Search,
    Users,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import DosenLayout from '@/Layouts/DosenLayout';
import type {
    DosenBimbinganStudent,
    LecturerSummary,
    SharedPageProps,
} from '@/types';

interface BimbinganIndexProps extends SharedPageProps {
    lecturer: LecturerSummary;
    students: DosenBimbinganStudent[];
    search: string;
    isEmptyState: boolean;
}

export default function Index({
    lecturer,
    students,
    search,
    isEmptyState,
}: BimbinganIndexProps) {
    const [query, setQuery] = useState(search);

    const handleSearch = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.get(
            '/dosen/bimbingan',
            query.trim() !== '' ? { q: query.trim() } : {},
            { preserveState: true, replace: true },
        );
    };

    const resolveStudentStatus = (student: DosenBimbinganStudent) => {
        if (student.d04Evaluation !== null) {
            return {
                label: 'Nilai Terkirim',
                className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                buttonLabel: 'Lihat Detail',
                buttonVariant: 'secondary' as const,
            };
        }

        if (student.approvedCount >= student.requiredSessions) {
            return {
                label: 'Siap Dinilai',
                className: 'border-sky-200 bg-sky-50 text-sky-700',
                buttonLabel: 'Isi Nilai Pembimbing',
                buttonVariant: 'primary' as const,
            };
        }

        return {
            label: 'Menunggu Pengesahan',
            className: 'border-amber-200 bg-amber-50 text-amber-800',
            buttonLabel: 'Periksa Logbook',
            buttonVariant: 'primary' as const,
        };
    };

    return (
        <DosenLayout activeMenu="bimbingan" lecturer={lecturer} canvasClassName="bg-brand-canvas">
            <Head title="Bimbingan Saya" />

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
                        Bimbingan Saya
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Kelola pembimbingan pasca-Seminar Proposal hingga Sidang Akhir, verifikasi berkas naskah, dan pengesahan sesi logbook mahasiswa bimbingan Anda.
                    </p>
                </div>

                <hr className="border-[#dce4f5]" />

                {isEmptyState ? (
                    <div className="rounded-[20px] border border-[#dce4f5] bg-white p-10 text-center shadow-[0_6px_18px_rgba(11,42,76,0.04)]">
                        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef3ff] text-brand-primary">
                            <Users className="h-6 w-6" />
                        </div>
                        <p className="mt-4 text-[14px] font-semibold text-brand-navy">
                            Kaprodi belum menugaskan Anda sebagai dosen pembimbing ujian tugas akhir pada periode ini.
                        </p>
                        <Link
                            href="/dosen/bimbingan"
                            className="mt-5 inline-flex min-h-[40px] items-center rounded-xl bg-brand-navy px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-primary"
                        >
                            Tampilkan Penugasan Sampel
                        </Link>
                    </div>
                ) : (
                    <>
                        {/* Filter Bar */}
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

                        {/* Table Card */}
                        <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.05)]">
                            <div className="flex flex-col gap-2 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div>
                                    <h2 className="font-display text-[17px] font-bold text-brand-primary">
                                        Daftar Mahasiswa Bimbingan
                                    </h2>
                                    <p className="mt-0.5 text-[12px] text-[#6f7a91]">
                                        Periksa logbook bimbingan tiap mahasiswa dan lengkapi Form Nilai Pembimbing setelah minimal 8 sesi disahkan.
                                    </p>
                                </div>
                                <span className="inline-flex w-fit items-center gap-1.5 rounded-full border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-navy">
                                    <Info className="h-3.5 w-3.5 text-brand-primary" />
                                    <span>{students.length} Penugasan Aktif</span>
                                </span>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[740px] text-left">
                                    <thead>
                                        <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                            <th className="px-6 py-3.5">Mahasiswa</th>
                                            <th className="px-4 py-3.5">Judul Skripsi</th>
                                            <th className="px-4 py-3.5">Progres</th>
                                            <th className="px-4 py-3.5">Status</th>
                                            <th className="px-6 py-3.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                        {students.length === 0 ? (
                                            <tr>
                                                <td colSpan={5} className="px-6 py-10 text-center text-[#6f7a91]">
                                                    Tidak ada mahasiswa bimbingan yang cocok dengan pencarian &ldquo;{search}&rdquo;.
                                                </td>
                                            </tr>
                                        ) : (
                                            students.map((student) => {
                                                const badge = resolveStudentStatus(student);
                                                return (
                                                    <tr
                                                        key={student.nim}
                                                        className="transition hover:bg-[#f7faff]"
                                                    >
                                                        <td className="px-6 py-4 align-top">
                                                            <p className="font-bold text-brand-navy">
                                                                {student.studentName}
                                                            </p>
                                                            <p className="mt-0.5 text-[11px] text-[#6f7a91]">
                                                                NIM {student.nim} · {student.supervisorRole}
                                                            </p>
                                                        </td>
                                                        <td className="max-w-[300px] px-4 py-4 align-top">
                                                            <p className="font-semibold leading-snug text-[#14213d]">
                                                                {student.thesisTitle}
                                                            </p>
                                                            <p className="mt-1 text-[11px] text-[#6f7a91]">
                                                                Bidang: {student.researchField}
                                                            </p>
                                                        </td>
                                                        <td className="px-4 py-4 align-top whitespace-nowrap">
                                                            <p className="font-bold text-brand-navy">
                                                                {student.approvedCount}/{student.requiredSessions} Sesi Sah
                                                            </p>
                                                            {student.pendingCount > 0 && (
                                                                <p className="mt-0.5 text-[11px] font-medium text-amber-700">
                                                                    {student.pendingCount} menunggu pengesahan
                                                                </p>
                                                            )}
                                                        </td>
                                                        <td className="px-4 py-4 align-top whitespace-nowrap">
                                                            <span
                                                                className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-semibold ${badge.className}`}
                                                            >
                                                                {student.d04Evaluation ? (
                                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                                ) : (
                                                                    <Clock className="h-3.5 w-3.5" />
                                                                )}
                                                                <span>{badge.label}</span>
                                                            </span>
                                                        </td>
                                                        <td className="px-6 py-4 text-right align-top whitespace-nowrap">
                                                            <Link
                                                                href={`/dosen/bimbingan/${student.nim}`}
                                                                className={`inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3.5 py-2 text-[11px] font-semibold transition ${
                                                                    badge.buttonVariant === 'primary'
                                                                        ? 'bg-brand-navy text-white hover:bg-brand-primary'
                                                                        : 'border border-[#cfdcf4] bg-white text-brand-navy hover:bg-[#f4f7ff]'
                                                                }`}
                                                            >
                                                                {badge.buttonVariant === 'primary' ? (
                                                                    <FileCheck className="h-3.5 w-3.5" />
                                                                ) : (
                                                                    <Eye className="h-3.5 w-3.5" />
                                                                )}
                                                                <span>{badge.buttonLabel}</span>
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
