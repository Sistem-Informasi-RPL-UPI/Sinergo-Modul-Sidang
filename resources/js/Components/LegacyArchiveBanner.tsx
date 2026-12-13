import { useForm } from '@inertiajs/react';
import { Archive, CheckCircle2, Download, FileUp, RotateCcw } from 'lucide-react';
import { useState, type ChangeEvent, type FormEvent } from 'react';
import type { LegacyArchiveInfo } from '@/types';

interface LegacyArchiveBannerProps {
    archive?: LegacyArchiveInfo | null;
}

export default function LegacyArchiveBanner({ archive }: LegacyArchiveBannerProps) {
    const [showUploadForm, setShowUploadForm] = useState(!archive?.file);
    const { data, setData, post, processing, errors, clearErrors, reset } = useForm<{
        archive_file: File | null;
        note: string;
    }>({
        archive_file: null,
        note: archive?.file?.note ?? '',
    });

    if (!archive?.isBypassed) {
        return null;
    }

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        clearErrors('archive_file');
        setData('archive_file', event.target.files?.[0] ?? null);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!data.archive_file) {
            return;
        }

        post(archive.uploadUrl, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('archive_file');
                setShowUploadForm(false);
            },
        });
    };

    return (
        <section className="rounded-[12px] border border-brand-sky-border bg-[#f4f8ff] p-5 shadow-2xs sm:p-6">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div className="min-w-0 space-y-1.5">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">
                            <CheckCircle2 className="h-3.5 w-3.5" />
                            <span>Lulus (Migrasi Prodi)</span>
                        </span>
                        <span className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary">
                            <Archive className="h-3.5 w-3.5" />
                            <span>Arsip Berkas {archive.stageLabel}</span>
                        </span>
                    </div>

                    <h2 className="font-display text-[17px] font-semibold text-brand-navy sm:text-[18px]">
                        Tahap {archive.stageLabel} Dinyatakan Lulus Sebelum Peluncuran Sistem
                    </h2>

                    <p className="text-[13px] leading-relaxed text-[#454555]">
                        Anda tetap dapat langsung mendaftar tahap berikutnya tanpa menunggu antrean penilaian ulang.
                        Unggah salinan arsip berkas {archive.stageLabel} dalam format ZIP (gabungan naskah/SK/berita acara dalam{' '}
                        <span className="font-semibold">.zip</span>, maks. 30 MB) untuk pendataan Prodi.
                    </p>

                    {archive.note && (
                        <p className="rounded-[8px] border border-brand-sky bg-white px-3 py-2 text-[12px] text-brand-navy">
                            <span className="font-semibold">Catatan Kaprodi:</span> {archive.note}
                        </p>
                    )}
                </div>

                {archive.file && (
                    <div className="shrink-0 rounded-[10px] border border-emerald-200 bg-white px-4 py-3 text-[12px]">
                        <p className="font-semibold text-emerald-700">Arsip Sudah Diunggah</p>
                        <p className="mt-0.5 max-w-[240px] truncate font-medium text-brand-navy">
                            {archive.file.fileName}
                        </p>
                        <p className="text-[#5c6a84]">
                            {archive.file.fileSizeLabel} · {archive.file.uploadedAt}
                        </p>
                        <div className="mt-2.5 flex flex-wrap items-center gap-3">
                            <a
                                href={archive.downloadUrl}
                                className="inline-flex items-center gap-1.5 font-semibold text-brand-primary hover:underline"
                            >
                                <Download className="h-3.5 w-3.5" />
                                <span>Unduh Arsip</span>
                            </a>
                            <button
                                type="button"
                                onClick={() => setShowUploadForm((prev) => !prev)}
                                className="inline-flex items-center gap-1.5 rounded-[8px] border border-[#cfdcf4] bg-[#f7faff] px-3 py-1 text-[11px] font-semibold text-brand-navy transition hover:bg-[#eef4ff]"
                            >
                                <RotateCcw className="h-3 w-3 text-brand-primary" />
                                <span>{showUploadForm ? 'Tutup Form' : 'Unggah Ulang Arsip (.zip)'}</span>
                            </button>
                        </div>
                    </div>
                )}
            </div>

            {showUploadForm && (
            <form
                onSubmit={handleSubmit}
                className="mt-4 grid grid-cols-1 gap-3 border-t border-brand-sky-border pt-4 md:grid-cols-12 md:items-end"
            >
                <div className="md:col-span-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <label
                            htmlFor={`legacy-file-${archive.stageLabel}`}
                            className="block text-[12px] font-semibold text-brand-navy"
                        >
                            {archive.file ? 'Perbarui Berkas Arsip (.zip)' : 'Pilih Berkas Arsip (.zip)'}
                        </label>
                        <span
                            className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold ${
                                data.archive_file || archive.file
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-slate-200 bg-slate-100 text-[#5c6a84]'
                            }`}
                        >
                            {data.archive_file
                                ? 'Siap diunggah'
                                : archive.file
                                  ? 'Sudah diunggah'
                                  : 'Belum diunggah'}
                        </span>
                    </div>
                    <input
                        id={`legacy-file-${archive.stageLabel}`}
                        type="file"
                        accept=".zip"
                        onChange={handleFileChange}
                        className={`mt-1.5 block w-full rounded-[8px] border px-3 py-2 text-[13px] text-brand-navy transition file:mr-3 file:rounded-[6px] file:border-0 file:px-3 file:py-1 file:text-[12px] file:font-semibold ${
                            data.archive_file || archive.file
                                ? 'border-emerald-300 bg-emerald-50/70 file:bg-emerald-100 file:text-emerald-700'
                                : 'border-dashed border-[#bfd2f2] bg-[#f8fbff] file:bg-brand-primary/10 file:text-brand-primary'
                        }`}
                    />
                    {errors.archive_file && (
                        <p className="mt-1 text-[12px] font-medium text-rose-600">
                            {errors.archive_file}
                        </p>
                    )}
                </div>

                <div className="md:col-span-4">
                    <label
                        htmlFor={`legacy-note-${archive.stageLabel}`}
                        className="block text-[12px] font-semibold text-brand-navy"
                    >
                        Keterangan Berkas (Opsional)
                    </label>
                    <input
                        id={`legacy-note-${archive.stageLabel}`}
                        type="text"
                        value={data.note}
                        onChange={(event) => setData('note', event.target.value)}
                        placeholder="Misal: Gabungan SK Pembimbing & Proposal Final"
                        className="mt-1.5 w-full rounded-[8px] border border-brand-sky-border bg-white px-3 py-2 text-[13px] text-brand-navy placeholder:text-slate-400 focus:border-brand-primary focus:outline-none"
                    />
                </div>

                <div className="md:col-span-3">
                    <button
                        type="submit"
                        disabled={processing || !data.archive_file}
                        className="inline-flex min-h-[40px] w-full items-center justify-center gap-2 rounded-[8px] bg-brand-primary px-4 py-2 text-[13px] font-semibold text-white shadow-2xs transition hover:bg-brand-deep disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <FileUp className="h-4 w-4 shrink-0" />
                        <span>{processing ? 'Mengunggah...' : archive.file ? 'Kirim Ulang Arsip' : 'Simpan Arsip'}</span>
                    </button>
                </div>
            </form>
            )}
        </section>
    );
}
