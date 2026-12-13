import { Head } from '@inertiajs/react';
import { Calendar, Download, Eye, FileText, MapPin } from 'lucide-react';
import StaffLayout from '@/Layouts/StaffLayout';
import type { OfficialLetterRecord, SharedPageProps, StaffSummary } from '@/types';

interface StaffArsipProps extends SharedPageProps {
    staff: StaffSummary;
    schedules: Array<{
        id: string;
        stageLabel: string;
        studentName: string;
        nim: string;
        dateLabel: string;
        timeSlot: string;
        roomName: string;
        isPublished: boolean;
    }>;
    documents: Array<{
        nim: string;
        studentName: string;
        thesisTitle: string;
        currentStage: string;
        supervisorSkNumber: string;
        kartuBimbinganUrl: string;
        formRevisiKelayakanUrl: string | null;
        formRevisiAkhirUrl: string | null;
    }>;
    publishedLetters: OfficialLetterRecord[];
}

export default function StaffArsipIndex({
    staff,
    schedules,
    documents,
    publishedLetters,
}: StaffArsipProps) {
    return (
        <StaffLayout activeMenu="arsip" staff={staff}>
            <Head title="Arsip Jadwal & Dokumen Prodi — Staff Kaprodi" />

            <div className="space-y-7 pt-2">
                <div>
                    <h1 className="font-display text-[26px] font-bold text-brand-navy sm:text-[30px]">
                        Arsip Jadwal &amp; Dokumen Prodi
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84] sm:text-[14px]">
                        Tampilan baca-saja untuk rekap jadwal sidang, Kartu Bimbingan, Form Catatan Perbaikan berceklis, dan arsip SK/Surat Tugas resmi yang telah diterbitkan.
                    </p>
                </div>

                {/* SK & Surat Tugas Terbit */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-2xs">
                    <div className="px-6 py-4">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Arsip SK &amp; Surat Tugas Resmi Terbit ({publishedLetters.length})
                        </h2>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[680px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Jenis &amp; Nomor Surat</th>
                                    <th className="px-4 py-3.5">Periode</th>
                                    <th className="px-4 py-3.5">Jumlah</th>
                                    <th className="px-6 py-3.5 text-right">Berkas PDF Resmi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#edf2fc] text-[13px]">
                                {publishedLetters.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="px-6 py-6 text-center text-[#6f7a91]">
                                            Belum ada SK atau Surat Tugas yang disahkan Kaprodi.
                                        </td>
                                    </tr>
                                ) : (
                                    publishedLetters.map((ltr) => (
                                        <tr key={ltr.id} className="hover:bg-[#f8faff]">
                                            <td className="px-6 py-3.5">
                                                <p className="font-bold text-brand-navy">{ltr.letterTypeLabel}</p>
                                                <p className="text-[11px] font-semibold text-brand-primary">{ltr.letterNumber}</p>
                                            </td>
                                            <td className="px-4 py-3.5 text-[#354666]">{ltr.periodLabel}</td>
                                            <td className="px-4 py-3.5 font-semibold text-brand-navy">
                                                {ltr.studentCount} mhs
                                            </td>
                                            <td className="px-6 py-3.5 text-right">
                                                <div className="inline-flex flex-wrap justify-end gap-2">
                                                    {ltr.scanViewUrl && (
                                                        <a
                                                            href={ltr.scanViewUrl}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1 text-[11px] font-semibold text-brand-primary hover:bg-[#eef4ff]"
                                                        >
                                                            <Eye className="h-3.5 w-3.5" />
                                                            <span>Lihat</span>
                                                        </a>
                                                    )}
                                                    {ltr.scanDownloadUrl && (
                                                        <a
                                                            href={ltr.scanDownloadUrl}
                                                            className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100"
                                                        >
                                                            <Download className="h-3.5 w-3.5" />
                                                            <span>Unduh PDF</span>
                                                        </a>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                {/* Rekap Jadwal Sidang */}
                <section className="rounded-[20px] border border-brand-sky bg-white p-5 shadow-2xs sm:p-6">
                    <h2 className="font-display text-[17px] font-bold text-brand-navy">
                        Jadwal Sidang Terdaftar ({schedules.length})
                    </h2>
                    <div className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                        {schedules.length === 0 ? (
                            <p className="text-[13px] text-[#6f7a91]">Belum ada jadwal sidang tercatat.</p>
                        ) : (
                            schedules.map((item) => (
                                <div
                                    key={item.id}
                                    className="rounded-[14px] border border-[#dce6fb] bg-[#f8faff] p-4 text-[12px]"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="rounded-full bg-brand-primary/10 px-2.5 py-0.5 text-[11px] font-bold text-brand-primary">
                                            {item.stageLabel}
                                        </span>
                                        <span className="text-[11px] font-semibold text-[#5c6a84]">
                                            {item.isPublished ? 'Dipublikasikan' : 'Internal'}
                                        </span>
                                    </div>
                                    <p className="mt-2 font-bold text-brand-navy">
                                        {item.studentName} (NIM {item.nim})
                                    </p>
                                    <p className="mt-1 flex items-center gap-1.5 text-[#354666]">
                                        <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>
                                            {item.dateLabel} · {item.timeSlot}
                                        </span>
                                    </p>
                                    <p className="mt-0.5 flex items-center gap-1.5 text-[#5c6a84]">
                                        <MapPin className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>{item.roomName}</span>
                                    </p>
                                </div>
                            ))
                        )}
                    </div>
                </section>

                {/* Arsip Dokumen Resmi Mahasiswa */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-2xs">
                    <div className="px-6 py-4">
                        <h2 className="font-display text-[17px] font-bold text-brand-navy">
                            Arsip Kartu Bimbingan &amp; Form Revisi Resmi Mahasiswa
                        </h2>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[780px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Mahasiswa</th>
                                    <th className="px-4 py-3.5">Tahap &amp; Nomor SK</th>
                                    <th className="px-6 py-3.5 text-right">Unduh Arsip (.docx)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#edf2fc] text-[13px]">
                                {documents.map((doc) => (
                                    <tr key={doc.nim} className="hover:bg-[#f8faff]">
                                        <td className="px-6 py-4">
                                            <p className="font-bold text-brand-navy">
                                                {doc.studentName} <span className="font-normal text-[#5c6a84]">({doc.nim})</span>
                                            </p>
                                            <p className="mt-0.5 text-[12px] text-[#354666]">{doc.thesisTitle}</p>
                                        </td>
                                        <td className="px-4 py-4">
                                            <p className="font-semibold text-brand-navy">{doc.currentStage}</p>
                                            <p className="text-[11px] text-[#5c6a84]">{doc.supervisorSkNumber}</p>
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <div className="inline-flex flex-wrap justify-end gap-2">
                                                <a
                                                    href={doc.kartuBimbinganUrl}
                                                    className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1 text-[11px] font-semibold text-brand-navy hover:bg-slate-50"
                                                >
                                                    <FileText className="h-3.5 w-3.5 text-brand-primary" />
                                                    <span>Kartu Bimbingan</span>
                                                </a>
                                                {doc.formRevisiKelayakanUrl && (
                                                    <a
                                                        href={doc.formRevisiKelayakanUrl}
                                                        className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1 text-[11px] font-semibold text-brand-navy hover:bg-slate-50"
                                                    >
                                                        <Download className="h-3.5 w-3.5 text-brand-primary" />
                                                        <span>Form Kelayakan</span>
                                                    </a>
                                                )}
                                                {doc.formRevisiAkhirUrl && (
                                                    <a
                                                        href={doc.formRevisiAkhirUrl}
                                                        className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1 text-[11px] font-semibold text-brand-navy hover:bg-slate-50"
                                                    >
                                                        <Download className="h-3.5 w-3.5 text-brand-primary" />
                                                        <span>Form Sidang Akhir</span>
                                                    </a>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </StaffLayout>
    );
}
