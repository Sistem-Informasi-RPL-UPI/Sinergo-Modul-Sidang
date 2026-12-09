import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Archive,
    ArrowLeft,
    CheckCircle2,
    Download,
    FastForward,
    Search,
    Settings2,
    Users,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type {
    KaprodiManagedStudent,
    KaprodiSummary,
    SharedPageProps,
} from '@/types';

interface LecturerOption {
    name: string;
    nip: string;
    expertise: string;
}

interface StudentManagementProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    students: KaprodiManagedStudent[];
    lecturers: LecturerOption[];
    filter: 'all' | 'fast_track' | 'normal';
    search: string;
    summary: {
        totalStudents: number;
        fastTrackCount: number;
        pendingArchivesCount: number;
    };
}

const FILTER_TABS = [
    { key: 'all' as const, label: 'Semua Mahasiswa' },
    { key: 'fast_track' as const, label: 'Mode Fast-Track' },
    { key: 'normal' as const, label: 'Alur Normal' },
] as const;

const STAGE_LABEL_MAP: Record<string, string> = {
    sempro: 'Seminar Proposal',
    kelayakan: 'Sidang Kelayakan',
    'sidang-akhir': 'Sidang Akhir',
    yudisium: 'Yudisium',
};

export default function Index({
    kaprodi,
    students,
    lecturers,
    filter,
    search,
    summary,
    flash,
}: StudentManagementProps) {
    const [searchInput, setSearchInput] = useState(search);
    const [editingStudent, setEditingStudent] = useState<KaprodiManagedStudent | null>(null);

    const placementForm = useForm<{
        fast_track_stage: string;
        fast_track_note: string;
        title: string;
        supervisor_1: string;
        supervisor_2: string;
        supervisor_sk_number: string;
    }>({
        fast_track_stage: '',
        fast_track_note: '',
        title: '',
        supervisor_1: '',
        supervisor_2: '',
        supervisor_sk_number: '',
    });

    const handleFilterChange = (nextFilter: 'all' | 'fast_track' | 'normal') => {
        router.get(
            '/kaprodi/mahasiswa',
            { filter: nextFilter, q: searchInput },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/kaprodi/mahasiswa',
            { filter, q: searchInput },
            { preserveState: true, preserveScroll: true }
        );
    };

    const openPlacementModal = (student: KaprodiManagedStudent) => {
        placementForm.clearErrors();
        placementForm.setData({
            fast_track_stage: student.fastTrackStage ?? '',
            fast_track_note: student.fastTrackNote ?? '',
            title: student.title ?? '',
            supervisor_1: student.supervisor1 ?? '',
            supervisor_2: student.supervisor2 ?? '',
            supervisor_sk_number: student.supervisorSkNumber ?? '',
        });
        setEditingStudent(student);
    };

    const handlePlacementSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!editingStudent) {
            return;
        }

        placementForm.post(`/kaprodi/mahasiswa/${editingStudent.nim}/penempatan`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditingStudent(null);
            },
        });
    };

    return (
        <KaprodiLayout activeMenu="mahasiswa" kaprodi={kaprodi}>
            <Head title="Manajemen Mahasiswa — Kaprodi" />

            <div className="space-y-6">
                {/* Header & Ringkasan */}
                <div className="flex flex-col gap-4 border-b border-brand-sky-border pb-6 pt-2 lg:flex-row lg:items-end lg:justify-between">
                    <div className="space-y-2">
                        <Link
                            href="/kaprodi/beranda"
                            className="inline-flex items-center gap-1.5 text-[13px] font-semibold text-brand-primary hover:underline"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            <span>Kembali ke Beranda</span>
                        </Link>
                        <h1 className="font-display text-[26px] font-bold tracking-[-0.02em] text-brand-primary sm:text-[30px]">
                            Manajemen Mahasiswa &amp; Fast-Track Migrasi
                        </h1>
                        <p className="max-w-3xl text-[13px] leading-relaxed text-[#5c6a84] sm:text-[14px]">
                            Tetapkan tahap awal mahasiswa angkatan berjalan beserta pembimbing &amp; nomor SK agar
                            mahasiswa dapat langsung mendaftar ke tahap lanjutan sambil mengumpulkan arsip berkas
                            tahap yang telah dilalui secara paralel.
                        </p>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {/* Kartu Statistik */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="rounded-[14px] border border-brand-sky-border bg-white p-4 shadow-2xs">
                        <div className="flex items-center gap-2 text-[12px] font-semibold text-[#5c6a84]">
                            <Users className="h-4 w-4 text-brand-primary" />
                            <span>Total Mahasiswa</span>
                        </div>
                        <p className="mt-2 font-display text-[26px] font-bold text-brand-navy">
                            {summary.totalStudents}
                        </p>
                    </div>
                    <div className="rounded-[14px] border border-brand-sky-border bg-white p-4 shadow-2xs">
                        <div className="flex items-center gap-2 text-[12px] font-semibold text-[#5c6a84]">
                            <FastForward className="h-4 w-4 text-brand-primary" />
                            <span>Mahasiswa Fast-Track</span>
                        </div>
                        <p className="mt-2 font-display text-[26px] font-bold text-brand-primary">
                            {summary.fastTrackCount}
                        </p>
                    </div>
                    <div className="rounded-[14px] border border-brand-sky-border bg-white p-4 shadow-2xs">
                        <div className="flex items-center gap-2 text-[12px] font-semibold text-[#5c6a84]">
                            <Archive className="h-4 w-4 text-amber-600" />
                            <span>Menunggu Arsip Migrasi</span>
                        </div>
                        <p className="mt-2 font-display text-[26px] font-bold text-amber-700">
                            {summary.pendingArchivesCount}
                        </p>
                    </div>
                </div>

                {/* Filter & Pencarian */}
                <div className="flex flex-col gap-3 rounded-[14px] border border-brand-sky-border bg-white p-4 shadow-2xs lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-wrap gap-2">
                        {FILTER_TABS.map((tab) => {
                            const active = filter === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    onClick={() => handleFilterChange(tab.key)}
                                    className={`min-h-[38px] rounded-[10px] px-3.5 py-1.5 text-[13px] font-semibold transition ${
                                        active
                                            ? 'bg-brand-primary text-white shadow-2xs'
                                            : 'bg-brand-card-soft text-[#5c6a84] hover:bg-brand-sky/40 hover:text-brand-navy'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            );
                        })}
                    </div>

                    <form onSubmit={handleSearchSubmit} className="flex w-full gap-2 lg:max-w-sm">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                type="search"
                                value={searchInput}
                                onChange={(e) => setSearchInput(e.target.value)}
                                placeholder="Cari NIM, nama, atau judul..."
                                className="min-h-[40px] w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft pl-9 pr-3 text-[13px] text-brand-navy placeholder:text-slate-400 focus:border-brand-primary focus:bg-white focus:outline-none"
                            />
                        </div>
                        <button
                            type="submit"
                            className="min-h-[40px] shrink-0 rounded-[10px] bg-brand-primary px-4 text-[13px] font-semibold text-white transition hover:bg-brand-deep"
                        >
                            Cari
                        </button>
                    </form>
                </div>

                {/* Daftar Mahasiswa */}
                {students.length === 0 ? (
                    <div className="rounded-[16px] border border-brand-sky-border bg-white p-8 text-center">
                        <p className="font-display text-[17px] font-semibold text-brand-navy">
                            Tidak Ada Mahasiswa Ditemukan
                        </p>
                        <p className="mt-1 text-[13px] text-[#5c6a84]">
                            Sesuaikan kata kunci pencarian atau pilih filter lainnya.
                        </p>
                    </div>
                ) : (
                    <div className="space-y-4">
                        {students.map((student) => (
                            <article
                                key={student.nim}
                                className="rounded-[16px] border border-brand-sky-border bg-white p-5 shadow-2xs sm:p-6"
                            >
                                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                    <div className="min-w-0 flex-1 space-y-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-[6px] bg-brand-card-soft px-2.5 py-0.5 text-[12px] font-semibold text-brand-primary">
                                                NIM {student.nim}
                                            </span>
                                            {student.angkatan && (
                                                <span className="rounded-[6px] border border-brand-sky-border bg-white px-2.5 py-0.5 text-[12px] font-medium text-[#5c6a84]">
                                                    Angkatan {student.angkatan}
                                                </span>
                                            )}
                                            {student.fastTrackStage ? (
                                                <span className="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-0.5 text-[11px] font-semibold text-indigo-800">
                                                    <FastForward className="h-3 w-3" />
                                                    <span>
                                                        Fast-Track: {STAGE_LABEL_MAP[student.fastTrackStage] ?? student.fastTrackStage}
                                                    </span>
                                                </span>
                                            ) : (
                                                <span className="rounded-full border border-slate-200 bg-slate-50 px-3 py-0.5 text-[11px] font-semibold text-slate-600">
                                                    Alur Reguler
                                                </span>
                                            )}
                                        </div>

                                        <h2 className="font-display text-[19px] font-semibold text-brand-navy">
                                            {student.name}
                                        </h2>

                                        <p className="text-[13px] text-[#454555]">
                                            <span className="font-semibold text-brand-navy">Judul TA:</span>{' '}
                                            {student.title || 'Belum ditetapkan'}
                                        </p>

                                        <div className="grid grid-cols-1 gap-2 pt-1 text-[12px] text-[#454555] sm:grid-cols-2 lg:grid-cols-3">
                                            <div>
                                                <span className="font-semibold text-brand-navy">Pembimbing 1:</span>{' '}
                                                {student.supervisor1 || '-'}
                                            </div>
                                            <div>
                                                <span className="font-semibold text-brand-navy">Pembimbing 2:</span>{' '}
                                                {student.supervisor2 || '-'}
                                            </div>
                                            <div>
                                                <span className="font-semibold text-brand-navy">No. SK:</span>{' '}
                                                {student.supervisorSkNumber || '-'}
                                            </div>
                                        </div>

                                        {student.fastTrackNote && (
                                            <p className="rounded-[8px] border border-brand-sky-border bg-brand-card-soft px-3 py-2 text-[12px] text-brand-navy">
                                                <span className="font-semibold">Catatan Migrasi:</span> {student.fastTrackNote}
                                            </p>
                                        )}
                                    </div>

                                    <button
                                        type="button"
                                        onClick={() => openPlacementModal(student)}
                                        className="inline-flex min-h-[40px] shrink-0 items-center justify-center gap-2 rounded-[10px] bg-brand-primary px-4 py-2 text-[13px] font-semibold text-white shadow-2xs transition hover:bg-brand-deep"
                                    >
                                        <Settings2 className="h-4 w-4 shrink-0" />
                                        <span>Atur Tahap &amp; Pembimbing</span>
                                    </button>
                                </div>

                                {student.archives.length > 0 && (
                                    <div className="mt-4 border-t border-brand-sky-border pt-4">
                                        <p className="text-[12px] font-bold uppercase tracking-wide text-[#5c6a84]">
                                            Kelengkapan Arsip Tahap Terlewati (Opsi A — Paralel)
                                        </p>
                                        <div className="mt-2.5 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                            {student.archives.map((arc) => (
                                                <div
                                                    key={`${student.nim}-${arc.stage}`}
                                                    className={`flex items-center justify-between gap-3 rounded-[10px] border p-3 text-[12px] ${
                                                        arc.uploaded
                                                            ? 'border-emerald-200 bg-emerald-50/50'
                                                            : 'border-amber-200 bg-amber-50/50'
                                                    }`}
                                                >
                                                    <div className="min-w-0">
                                                        <p className="font-semibold text-brand-navy">
                                                            {arc.stageLabel}
                                                        </p>
                                                        {arc.uploaded ? (
                                                            <p className="truncate text-emerald-700">
                                                                {arc.fileName} ({arc.fileSizeLabel})
                                                            </p>
                                                        ) : (
                                                            <p className="text-amber-800">
                                                                Belum diunggah mahasiswa
                                                            </p>
                                                        )}
                                                    </div>

                                                    {arc.uploaded && arc.downloadUrl && (
                                                        <a
                                                            href={arc.downloadUrl}
                                                            className="inline-flex shrink-0 items-center gap-1 rounded-[8px] border border-emerald-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-50"
                                                        >
                                                            <Download className="h-3.5 w-3.5" />
                                                            <span>Unduh</span>
                                                        </a>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </article>
                        ))}
                    </div>
                )}
            </div>

            {/* Modal Atur Tahap & Pembimbing */}
            {editingStudent && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="modal-placement-title"
                >
                    <div className="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-[16px] bg-white p-5 shadow-xl sm:p-6">
                        <div className="flex items-start justify-between gap-3 border-b border-brand-sky-border pb-3">
                            <div>
                                <h3
                                    id="modal-placement-title"
                                    className="font-display text-[19px] font-bold text-brand-navy"
                                >
                                    Atur Tahap &amp; Pembimbing
                                </h3>
                                <p className="mt-0.5 text-[13px] text-[#5c6a84]">
                                    {editingStudent.name} · NIM {editingStudent.nim}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setEditingStudent(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        <form onSubmit={handlePlacementSubmit} className="mt-4 space-y-4">
                            <div>
                                <label
                                    htmlFor="placement-stage"
                                    className="block text-[13px] font-semibold text-brand-navy"
                                >
                                    Tahap Terbuka (Fast-Track)
                                </label>
                                <select
                                    id="placement-stage"
                                    value={placementForm.data.fast_track_stage}
                                    onChange={(e) => placementForm.setData('fast_track_stage', e.target.value)}
                                    className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                >
                                    <option value="">Alur Normal (Mulai dari Resume Kehadiran)</option>
                                    <option value="sempro">Langsung Buka Seminar Proposal</option>
                                    <option value="kelayakan">Langsung Buka Sidang Kelayakan (Sempro Lulus)</option>
                                    <option value="sidang-akhir">Langsung Buka Sidang Akhir (Sempro &amp; Kelayakan Lulus)</option>
                                    <option value="yudisium">Langsung Buka Yudisium (Seluruh Sidang Lulus)</option>
                                </select>
                                {placementForm.errors.fast_track_stage && (
                                    <p className="mt-1 text-[12px] text-rose-600">
                                        {placementForm.errors.fast_track_stage}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="placement-title"
                                    className="block text-[13px] font-semibold text-brand-navy"
                                >
                                    Judul Tugas Akhir
                                </label>
                                <input
                                    id="placement-title"
                                    type="text"
                                    value={placementForm.data.title}
                                    onChange={(e) => placementForm.setData('title', e.target.value)}
                                    placeholder="Masukkan judul tugas akhir mahasiswa..."
                                    className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="placement-sup-1"
                                        className="block text-[13px] font-semibold text-brand-navy"
                                    >
                                        Pembimbing 1
                                    </label>
                                    <select
                                        id="placement-sup-1"
                                        value={placementForm.data.supervisor_1}
                                        onChange={(e) => placementForm.setData('supervisor_1', e.target.value)}
                                        className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                    >
                                        <option value="">— Belum Ditetapkan —</option>
                                        {lecturers.map((lec) => (
                                            <option key={`s1-${lec.name}`} value={lec.name}>
                                                {lec.name}
                                            </option>
                                        ))}
                                    </select>
                                    {placementForm.errors.supervisor_1 && (
                                        <p className="mt-1 text-[12px] text-rose-600">
                                            {placementForm.errors.supervisor_1}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label
                                        htmlFor="placement-sup-2"
                                        className="block text-[13px] font-semibold text-brand-navy"
                                    >
                                        Pembimbing 2
                                    </label>
                                    <select
                                        id="placement-sup-2"
                                        value={placementForm.data.supervisor_2}
                                        onChange={(e) => placementForm.setData('supervisor_2', e.target.value)}
                                        className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                    >
                                        <option value="">— Belum Ditetapkan —</option>
                                        {lecturers.map((lec) => (
                                            <option key={`s2-${lec.name}`} value={lec.name}>
                                                {lec.name}
                                            </option>
                                        ))}
                                    </select>
                                    {placementForm.errors.supervisor_2 && (
                                        <p className="mt-1 text-[12px] text-rose-600">
                                            {placementForm.errors.supervisor_2}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <label
                                    htmlFor="placement-sk"
                                    className="block text-[13px] font-semibold text-brand-navy"
                                >
                                    Nomor SK Pembimbing
                                </label>
                                <input
                                    id="placement-sk"
                                    type="text"
                                    value={placementForm.data.supervisor_sk_number}
                                    onChange={(e) => placementForm.setData('supervisor_sk_number', e.target.value)}
                                    placeholder="Contoh: SK/410/UN40.C7/2025"
                                    className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3.5 py-2.5 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                />
                            </div>

                            <div>
                                <label
                                    htmlFor="placement-note"
                                    className="block text-[13px] font-semibold text-brand-navy"
                                >
                                    Catatan Migrasi Prodi (Opsional)
                                </label>
                                <textarea
                                    id="placement-note"
                                    rows={2}
                                    value={placementForm.data.fast_track_note}
                                    onChange={(e) => placementForm.setData('fast_track_note', e.target.value)}
                                    placeholder="Misal: Angkatan 2022, Sempro & Kelayakan lulus semester lalu."
                                    className="mt-1.5 w-full rounded-[10px] border border-brand-sky-border bg-brand-card-soft px-3.5 py-2 text-[13px] text-brand-navy focus:border-brand-primary focus:bg-white focus:outline-none"
                                />
                            </div>

                            <FormErrorBanner errors={placementForm.errors} />

                            <div className="flex flex-wrap items-center justify-end gap-2 border-t border-brand-sky-border pt-4">
                                <button
                                    type="button"
                                    onClick={() => setEditingStudent(null)}
                                    disabled={placementForm.processing}
                                    className="min-h-[40px] rounded-[10px] border border-brand-sky-border bg-white px-4 py-2 text-[13px] font-semibold text-brand-navy hover:bg-slate-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={placementForm.processing}
                                    className="min-h-[40px] rounded-[10px] bg-brand-primary px-5 py-2 text-[13px] font-semibold text-white shadow-2xs hover:bg-brand-deep disabled:opacity-60"
                                >
                                    {placementForm.processing ? 'Menyimpan...' : 'Simpan Penempatan'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </KaprodiLayout>
    );
}
