import { useForm } from '@inertiajs/react';
import { FileCheck2, X } from 'lucide-react';
import { useEffect, useState, type ChangeEvent, type DragEvent, type FormEvent } from 'react';
import type { DefenseScheduleItem } from '@/types';

interface ResumeUploadModalProps {
    session: DefenseScheduleItem | null;
    onClose: () => void;
}

const MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024;
const ALLOWED_MIME_TYPES = new Set([
    'application/pdf',
    'image/jpeg',
    'image/png',
]);

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export default function ResumeUploadModal({
    session,
    onClose,
}: ResumeUploadModalProps) {
    const [isDragging, setIsDragging] = useState(false);
    const [clientFileError, setClientFileError] = useState<string | null>(null);
    const isOpen = Boolean(session);

    const { data, setData, post, processing, progress, errors, clearErrors, reset } = useForm<{
        defense_session_id: number;
        defense_label: string;
        resume_file: File | null;
    }>({
        defense_session_id: session?.id ?? 0,
        defense_label: session ? `${session.studentName} - ${session.thesisTitle}` : '',
        resume_file: null,
    });

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        setData({
            defense_session_id: session?.id ?? 0,
            defense_label: session ? `${session.studentName} - ${session.thesisTitle}` : '',
            resume_file: null,
        });
        setClientFileError(null);
        clearErrors();

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !processing) {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isOpen, session?.id]);

    if (!isOpen) {
        return null;
    }

    const isDeadlinePassed = Boolean(session?.resumeDeadlinePassed);

    const validateAndAssignFile = (file: File | null) => {
        setClientFileError(null);
        clearErrors('resume_file');

        if (!file) {
            setData('resume_file', null);
            return;
        }

        const extension = file.name.split('.').pop()?.toLowerCase() ?? '';
        const isAllowedExt = ['pdf', 'jpg', 'jpeg', 'png'].includes(extension);
        const isAllowedMime = file.type === '' || ALLOWED_MIME_TYPES.has(file.type);

        if (!isAllowedExt || !isAllowedMime) {
            setClientFileError('Format berkas harus PDF, JPG, atau PNG.');
            setData('resume_file', null);
            return;
        }

        if (file.size > MAX_FILE_SIZE_BYTES) {
            setClientFileError('Ukuran berkas melebihi batas maksimal 5 MB.');
            setData('resume_file', null);
            return;
        }

        setData('resume_file', file);
    };

    const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0] ?? null;
        validateAndAssignFile(file);
    };

    const handleDragOver = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setIsDragging(true);
    };

    const handleDragLeave = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setIsDragging(false);
    };

    const handleDrop = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setIsDragging(false);
        const file = event.dataTransfer.files?.[0] ?? null;
        validateAndAssignFile(file);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!data.resume_file) {
            setClientFileError('Pilih berkas scan resume terlebih dahulu sebelum mengirim.');
            return;
        }

        post('/mahasiswa/resume-kehadiran', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('resume_file', 'defense_label');
                onClose();
            },
        });
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
            onClick={() => {
                if (!processing) {
                    onClose();
                }
            }}
            role="dialog"
            aria-modal="true"
            aria-labelledby="resume-modal-title"
        >
            <div
                className="max-h-[90vh] w-full max-w-[720px] overflow-y-auto rounded-[12px] bg-brand-card p-5 shadow-xl sm:p-6"
                onClick={(event) => event.stopPropagation()}
            >
                <div className="flex items-center justify-between gap-4">
                    <div className="flex items-center gap-2">
                        <img
                            src="/images/figma/icons/resume-doc.svg"
                            alt=""
                            className="shrink-0"
                        />
                        <h3
                            id="resume-modal-title"
                            className="font-display text-[18px] font-medium leading-snug text-brand-primary sm:text-[20px]"
                        >
                            Resume
                        </h3>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        disabled={processing}
                        className="rounded-lg p-1.5 text-slate-500 transition hover:bg-white/80 hover:text-brand-navy disabled:opacity-50"
                        aria-label="Tutup modal resume"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <div className="mt-4 rounded-[8px] bg-white p-4">
                    <p className="text-[13px] font-medium leading-[16px] text-[#454555]">
                        Sidang yang dipilih
                    </p>
                    <p className="mt-1 text-[15px] font-medium leading-[24px] text-brand-primary sm:text-[16px]">
                        {session?.studentName} - {session?.thesisTitle}
                    </p>
                </div>

                {isDeadlinePassed ? (
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                disabled
                                className="inline-flex h-[32px] cursor-not-allowed items-center gap-1.5 rounded-[8px] bg-[#e3e8f0] px-4 text-[13px] font-medium text-white"
                            >
                                <img
                                    src="/images/figma/icons/download.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <span>Unduh Template</span>
                            </button>
                            <p className="text-[13px] font-light leading-[18.2px] text-[#454555]">
                                Melewati batas unggah resume 2×24 jam terlewat
                            </p>
                        </div>

                        <button
                            type="button"
                            onClick={onClose}
                            className="rounded-[8px] bg-white px-5 py-2 text-[14px] font-medium text-brand-primary shadow-2xs transition hover:bg-slate-50"
                        >
                            Tutup
                        </button>
                    </div>
                ) : (
                    <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <a
                                href="/mahasiswa/resume-kehadiran/template"
                                className="inline-flex h-[32px] items-center gap-1.5 rounded-[8px] bg-brand-primary px-4 text-[13px] font-medium text-white shadow-2xs transition hover:bg-brand-deep"
                            >
                                <img
                                    src="/images/figma/icons/download.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <span>Unduh Template</span>
                            </a>
                        </div>

                        <label
                            htmlFor="resume-file-input"
                            onDragOver={handleDragOver}
                            onDragLeave={handleDragLeave}
                            onDrop={handleDrop}
                            className={`flex cursor-pointer flex-col items-center justify-center gap-2 rounded-[12px] p-6 text-center transition sm:p-8 ${
                                data.resume_file
                                    ? 'border-2 border-solid border-emerald-300 bg-emerald-50/70'
                                    : isDragging
                                      ? 'border-2 border-dashed border-brand-primary bg-blue-50/70'
                                      : 'border-2 border-dashed border-[#bfd2f2] bg-[#f8fbff] hover:border-brand-primary/60'
                            }`}
                        >
                            <input
                                id="resume-file-input"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                onChange={handleFileChange}
                                className="sr-only"
                            />

                            {data.resume_file ? (
                                <div className="flex flex-col items-center gap-1.5">
                                    <FileCheck2 className="h-8 w-8 text-emerald-600" />
                                    <p className="text-[15px] font-semibold text-brand-primary">
                                        {data.resume_file.name}
                                    </p>
                                    <p className="text-[12px] text-[#454555]">
                                        {formatFileSize(data.resume_file.size)} · Klik atau seret ulang untuk mengganti berkas
                                    </p>
                                </div>
                            ) : (
                                <>
                                    <img
                                        src="/images/figma/icons/upload-cloud.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                    <div className="space-y-1">
                                        <p className="text-[15px] font-medium leading-[24px] text-brand-primary sm:text-[16px]">
                                            Pilih atau seret berkas scan resume ke sini
                                        </p>
                                        <p className="text-[13px] font-normal leading-[18.2px] text-[#454555]">
                                            Format PDF, JPG, atau PNG, maksimal 5 MB
                                        </p>
                                    </div>
                                </>
                            )}
                        </label>

                        {(clientFileError || errors.resume_file || errors.defense_session_id) && (
                            <p className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[13px] font-medium text-rose-700">
                                {clientFileError || errors.resume_file || errors.defense_session_id}
                            </p>
                        )}

                        {progress && (
                            <div className="space-y-1">
                                <div className="h-2 w-full overflow-hidden rounded-full bg-white">
                                    <div
                                        className="h-full bg-brand-primary transition-all"
                                        style={{ width: `${progress.percentage ?? 0}%` }}
                                    />
                                </div>
                                <p className="text-right text-[11px] font-medium text-[#454555]">
                                    Mengunggah {progress.percentage ?? 0}%
                                </p>
                            </div>
                        )}

                        <div className="flex items-center justify-end gap-2 pt-1">
                            <button
                                type="button"
                                onClick={onClose}
                                disabled={processing}
                                className="rounded-[8px] bg-white px-6 py-2 text-[15px] font-medium text-brand-primary shadow-2xs transition hover:bg-slate-50 disabled:opacity-60"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={processing || !data.resume_file}
                                className="rounded-[8px] bg-brand-primary px-6 py-2 text-[15px] font-medium text-white shadow-2xs transition hover:bg-brand-deep disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {processing ? 'Mengirim...' : 'Kirim'}
                            </button>
                        </div>
                    </form>
                )}
            </div>
        </div>
    );
}
