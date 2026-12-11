import { Head, Link, useForm } from '@inertiajs/react';
import { AlertCircle, BookOpen, Calendar, CheckCircle2, Download, Plus, X } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type { GuidanceSummary, SharedPageProps, StudentSummary } from '@/types';

interface BimbinganPageProps extends SharedPageProps {
    student: StudentSummary;
    semproCompleted: boolean;
    guidanceSummary: GuidanceSummary;
}

export default function BimbinganIndex({
    student,
    semproCompleted,
    guidanceSummary,
    flash,
}: BimbinganPageProps) {
    const [selectedSupervisor, setSelectedSupervisor] = useState<1 | 2>(1);
    const [modalOpen, setModalOpen] = useState(false);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm<{
        supervisor_slot: 1 | 2;
        session_date: string;
        topic: string;
        notes: string;
    }>({
        supervisor_slot: 1,
        session_date: new Date().toISOString().slice(0, 10),
        topic: '',
        notes: '',
    });

    const filteredSessions = guidanceSummary.sessions.filter(
        (item) => item.supervisorSlot === selectedSupervisor,
    );

    const handleOpenModal = () => {
        clearErrors();
        setData('supervisor_slot', selectedSupervisor);
        setModalOpen(true);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/bimbingan', {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                reset('topic', 'notes');
            },
        });
    };

    return (
        <MahasiswaLayout activeMenu="bimbingan" student={student} canvasClassName="bg-brand-canvas">
            <Head title="Bimbingan Tugas Akhir" />

            <div className="space-y-7">
                {/* Header */}
                <div className="space-y-4 border-b border-brand-sky pb-6 pt-2">
                    <Link
                        href="/mahasiswa/beranda"
                        className="inline-flex items-center gap-1.5 text-[15px] font-medium text-brand-primary transition hover:underline"
                    >
                        <img src="/images/figma/icons/arrow-left.svg" alt="" className="shrink-0" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                                Bimbingan
                            </h1>
                            <p className="mt-1.5 text-[14px] text-brand-navy sm:text-[15px]">
                                Catat dan pantau progres bimbingan minimal {guidanceSummary.requiredCount}x dengan setiap pembimbing sebelum mendaftar Sidang Kelayakan.
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2.5 self-start sm:self-end">
                            {guidanceSummary.isRequirementMet ? (
                                <a
                                    href="/mahasiswa/bimbingan/kartu-bimbingan"
                                    className="inline-flex shrink-0 items-center gap-1.5 rounded-[8px] border border-[#cfdcf4] bg-white px-4 py-2 text-[13px] font-semibold text-brand-navy transition hover:border-brand-primary hover:text-brand-primary"
                                >
                                    <Download className="h-4 w-4 text-brand-primary" />
                                    <span>Unduh Kartu Bimbingan (.docx)</span>
                                </a>
                            ) : (
                                <span
                                    title="Minimal 8 sesi Pembimbing 1 dan 8 sesi Pembimbing 2 disahkan terlebih dahulu."
                                    className="inline-flex shrink-0 cursor-not-allowed items-center gap-1.5 rounded-[8px] border border-slate-200 bg-slate-100 px-4 py-2 text-[13px] font-semibold text-slate-500"
                                >
                                    <Download className="h-4 w-4 text-slate-400" />
                                    <span>
                                        Unduh Kartu Bimbingan (Terkunci · {guidanceSummary.p1Count}/{guidanceSummary.requiredCount} P1, {guidanceSummary.p2Count}/{guidanceSummary.requiredCount} P2)
                                    </span>
                                </span>
                            )}

                            {guidanceSummary.isRequirementMet && (
                                <Link
                                    href="/mahasiswa/sidang-kelayakan"
                                    className="inline-flex shrink-0 items-center rounded-[8px] bg-brand-primary px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-brand-deep"
                                >
                                    Lanjut Daftar Sidang Kelayakan →
                                </Link>
                            )}
                        </div>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {flash?.warning && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] font-medium text-amber-900">
                        <AlertCircle className="h-4 w-4 shrink-0 text-amber-600" />
                        <span>{flash.warning}</span>
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {!semproCompleted && (
                    <div className="flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                Anda belum mengirim pendaftaran Seminar Proposal. Selesaikan tahap Seminar Proposal terlebih dahulu untuk membuka menu Bimbingan di sidebar.
                            </span>
                        </div>
                        <Link
                            href="/mahasiswa/seminar-proposal"
                            className="inline-flex shrink-0 items-center self-start rounded-[8px] bg-amber-600 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-700 sm:self-center"
                        >
                            Ke Seminar Proposal →
                        </Link>
                    </div>
                )}

                {/* Progress Cards P1 & P2 */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="flex items-center justify-between gap-4 rounded-[12px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center gap-3.5">
                            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-brand-card text-brand-primary">
                                <BookOpen className="h-5 w-5" />
                            </div>
                            <div>
                                <p className="text-[12px] font-semibold uppercase tracking-[0.6px] text-[#6f7a91]">
                                    Pembimbing 1
                                </p>
                                <p className="text-[15px] font-semibold text-brand-navy">
                                    {guidanceSummary.supervisors[0]?.name}
                                </p>
                                <p className="mt-0.5 text-[13px] text-[#454555]">
                                    {guidanceSummary.p1Count} dari {guidanceSummary.requiredCount} sesi
                                </p>
                            </div>
                        </div>

                        <span
                            className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-semibold ${
                                guidanceSummary.p1Count >= guidanceSummary.requiredCount
                                    ? 'bg-[#1bb354] text-white'
                                    : 'bg-amber-100 text-amber-800'
                            }`}
                        >
                            {guidanceSummary.p1Count >= guidanceSummary.requiredCount
                                ? 'Memenuhi'
                                : 'Belum Cukup'}
                        </span>
                    </div>

                    <div className="flex items-center justify-between gap-4 rounded-[12px] border border-brand-sky bg-white p-5 shadow-2xs">
                        <div className="flex items-center gap-3.5">
                            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-brand-card text-brand-primary">
                                <BookOpen className="h-5 w-5" />
                            </div>
                            <div>
                                <p className="text-[12px] font-semibold uppercase tracking-[0.6px] text-[#6f7a91]">
                                    Pembimbing 2
                                </p>
                                <p className="text-[15px] font-semibold text-brand-navy">
                                    {guidanceSummary.supervisors[1]?.name}
                                </p>
                                <p className="mt-0.5 text-[13px] text-[#454555]">
                                    {guidanceSummary.p2Count} dari {guidanceSummary.requiredCount} sesi
                                </p>
                            </div>
                        </div>

                        <span
                            className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-semibold ${
                                guidanceSummary.p2Count >= guidanceSummary.requiredCount
                                    ? 'bg-[#1bb354] text-white'
                                    : 'bg-amber-100 text-amber-800'
                            }`}
                        >
                            {guidanceSummary.p2Count >= guidanceSummary.requiredCount
                                ? 'Memenuhi'
                                : 'Belum Cukup'}
                        </span>
                    </div>
                </div>

                {/* Dropdown Pembimbing + Tombol Tambah Sesi (Figma 1590:10548) */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="w-full sm:max-w-[467px]">
                        <label htmlFor="supervisor-filter" className="sr-only">
                            Pilih Dosen Pembimbing
                        </label>
                        <select
                            id="supervisor-filter"
                            value={selectedSupervisor}
                            onChange={(e) => setSelectedSupervisor(Number(e.target.value) as 1 | 2)}
                            className="w-full rounded-[8px] border border-brand-sky bg-white px-4 py-3 text-[15px] text-brand-navy focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                        >
                            {guidanceSummary.supervisors.map((sup) => (
                                <option key={sup.slot} value={sup.slot}>
                                    {sup.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <button
                        type="button"
                        onClick={handleOpenModal}
                        className="inline-flex items-center justify-center gap-2 self-start rounded-[8px] bg-[#1bb354] px-5 py-3 text-[15px] font-semibold text-white transition hover:bg-[#179948] sm:self-auto"
                    >
                        <Plus className="h-5 w-5 shrink-0" />
                        <span>Tambah Sesi</span>
                    </button>
                </div>

                {/* Log Sesi Bimbingan */}
                <section className="rounded-[12px] border border-brand-sky bg-white p-5 shadow-2xs sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-brand-sky/70 pb-4">
                        <h2 className="font-display text-[18px] font-semibold text-brand-primary sm:text-[20px]">
                            Riwayat Sesi Bimbingan
                        </h2>
                        <span className="rounded-full bg-brand-card px-3 py-1 text-[12px] font-semibold text-brand-navy">
                            {filteredSessions.length} Sesi Tercatat
                        </span>
                    </div>

                    <div className="mt-4 overflow-x-auto">
                        <table className="min-w-[600px] w-full text-left text-[13px]">
                            <thead className="border-b border-brand-sky bg-brand-card text-brand-navy">
                                <tr>
                                    <th className="px-4 py-3 font-bold">Ke</th>
                                    <th className="px-4 py-3 font-bold">Tanggal</th>
                                    <th className="px-4 py-3 font-bold">Topik Pembahasan</th>
                                    <th className="px-4 py-3 font-bold">Catatan</th>
                                    <th className="px-4 py-3 text-right font-bold">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {filteredSessions.map((session, idx) => (
                                    <tr key={session.id}>
                                        <td className="px-4 py-3 font-semibold text-brand-navy">
                                            #{idx + 1}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-[#454555]">
                                            <span className="inline-flex items-center gap-1.5">
                                                <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                                {session.sessionDate}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-medium text-brand-navy">
                                            {session.topic}
                                        </td>
                                        <td className="px-4 py-3 text-[#454555]">{session.notes}</td>
                                        <td className="px-4 py-3 text-right">
                                            <span className="inline-flex items-center gap-1 rounded-full bg-[#1bb354] px-2.5 py-0.5 text-[11px] font-semibold text-white">
                                                {session.status}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {/* Modal Tambah Sesi Bimbingan */}
            {modalOpen && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="tambah-sesi-title"
                >
                    <div className="w-full max-w-lg rounded-[16px] border border-brand-sky bg-white p-6 shadow-xl">
                        <div className="flex items-center justify-between border-b border-brand-sky pb-3">
                            <h2
                                id="tambah-sesi-title"
                                className="font-display text-[20px] font-semibold text-brand-primary"
                            >
                                Tambah Sesi Bimbingan
                            </h2>
                            <button
                                type="button"
                                onClick={() => setModalOpen(false)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                            <div className="space-y-1.5">
                                <label
                                    htmlFor="modal-supervisor"
                                    className="block text-[14px] font-medium text-brand-navy"
                                >
                                    Dosen Pembimbing
                                </label>
                                <select
                                    id="modal-supervisor"
                                    value={data.supervisor_slot}
                                    onChange={(e) =>
                                        setData('supervisor_slot', Number(e.target.value) as 1 | 2)
                                    }
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-3.5 py-2.5 text-[14px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                >
                                    {guidanceSummary.supervisors.map((sup) => (
                                        <option key={sup.slot} value={sup.slot}>
                                            {sup.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="modal-date"
                                    className="block text-[14px] font-medium text-brand-navy"
                                >
                                    Tanggal Bimbingan
                                </label>
                                <input
                                    id="modal-date"
                                    type="date"
                                    value={data.session_date}
                                    onChange={(e) => setData('session_date', e.target.value)}
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-3.5 py-2.5 text-[14px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                                {errors.session_date && (
                                    <p className="text-[12px] font-medium text-rose-600">
                                        {errors.session_date}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="modal-topic"
                                    className="block text-[14px] font-medium text-brand-navy"
                                >
                                    Topik / Materi Konsultasi <span className="text-brand-primary">*</span>
                                </label>
                                <input
                                    id="modal-topic"
                                    type="text"
                                    value={data.topic}
                                    onChange={(e) => setData('topic', e.target.value)}
                                    placeholder="Contoh: Review Bab IV dan hasil pengujian unit"
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-3.5 py-2.5 text-[14px] text-brand-navy placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                />
                                {errors.topic && (
                                    <p className="text-[12px] font-medium text-rose-600">
                                        {errors.topic}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="modal-notes"
                                    className="block text-[14px] font-medium text-brand-navy"
                                >
                                    Catatan / Arahan Pembimbing
                                </label>
                                <textarea
                                    id="modal-notes"
                                    rows={3}
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                    placeholder="Ringkasan masukan dari dosen pembimbing..."
                                    className="w-full rounded-[8px] border border-brand-sky bg-white px-3.5 py-2.5 text-[14px] text-brand-navy placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                                />
                            </div>

                            <FormErrorBanner errors={errors} />

                            <div className="flex justify-end gap-3 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setModalOpen(false)}
                                    className="rounded-[8px] border border-[#c9d3e6] bg-white px-5 py-2 text-[14px] font-medium text-[#7d8590] hover:bg-slate-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="rounded-[8px] bg-[#1bb354] px-5 py-2 text-[14px] font-semibold text-white hover:bg-[#179948] disabled:opacity-50"
                                >
                                    {processing ? 'Menyimpan...' : 'Simpan Sesi'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </MahasiswaLayout>
    );
}
