import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    CheckCircle2,
    Clock,
    Download,
    ExternalLink,
    Eye,
    Search,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import { handleScoreKeyDown } from '@/utils/scoreInput';
import type {
    KaprodiSummary,
    KaprodiYudisiumItem,
    SharedPageProps,
} from '@/types';

interface YudisiumKaprodiProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    items: KaprodiYudisiumItem[];
    predicates: string[];
    search: string;
    errors?: Record<string, string>;
}

const STATUS_BADGES = {
    pending_check: {
        label: 'Cek Transkrip & Berkas',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    ready_approval: {
        label: 'Siap Penjadwalan Yudisium',
        className: 'border-sky-200 bg-sky-50 text-sky-800',
    },
    scheduled: {
        label: 'Terjadwal · Menunggu ACC',
        className: 'border-indigo-200 bg-indigo-50 text-indigo-800',
    },
    approved: {
        label: 'Yudisium Di-ACC · Hasil Terbit',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
} as const;

function formatDatePickerToIndonesian(isoDate: string): string {
    if (!isoDate) return '';
    const parsed = new Date(`${isoDate}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) return isoDate;
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${days[parsed.getDay()]}, ${String(parsed.getDate()).padStart(2, '0')} ${months[parsed.getMonth()]} ${parsed.getFullYear()}`;
}

export default function Index({
    kaprodi,
    items,
    predicates,
    search,
    flash,
    errors,
}: YudisiumKaprodiProps) {
    const [query, setQuery] = useState(search);
    const [activeItem, setActiveItem] = useState<KaprodiYudisiumItem | null>(null);
    const [transcriptVerified, setTranscriptVerified] = useState(false);
    const [gpa, setGpa] = useState('3.75');
    const [totalCredits, setTotalCredits] = useState('144');
    const [predicate, setPredicate] = useState(predicates[0] ?? 'Sangat Memuaskan');
    const [yudisiumDate, setYudisiumDate] = useState(() => new Date().toISOString().slice(0, 10));
    const [skNumber, setSkNumber] = useState('SK/124/UN40.C7/YUD/2025');
    const [submitting, setSubmitting] = useState(false);

    const handleSearch = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.get(
            '/kaprodi/yudisium',
            query.trim() !== '' ? { q: query.trim() } : {},
            { preserveState: true, replace: true },
        );
    };

    const openApprovalModal = (item: KaprodiYudisiumItem) => {
        setActiveItem(item);
        setTranscriptVerified(item.transcriptVerified);
        const initialGpa = Number(item.gpa) > 0 ? Number(item.gpa).toFixed(2) : '3.75';
        const initialCredits = item.totalCredits > 0 ? String(item.totalCredits) : '144';
        setGpa(initialGpa);
        setTotalCredits(initialCredits);
        setPredicate(
            item.predicate ||
                (Number(initialGpa) >= 3.76 ? predicates[0] : predicates[1] ?? predicates[0]),
        );
        setYudisiumDate(item.yudisiumDateIso || new Date().toISOString().slice(0, 10));
        setSkNumber(
            item.skNumber || `SK/${120 + Number(item.nim.slice(-2) || 1)}/UN40.C7/YUD/2025`,
        );
    };

    const handleScheduleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!activeItem) return;
        setSubmitting(true);
        router.post(
            `/kaprodi/yudisium/${activeItem.nim}/jadwalkan`,
            {
                transcript_verified: transcriptVerified ? '1' : '',
                gpa,
                total_credits: totalCredits,
                predicate,
                yudisium_date: yudisiumDate,
                sk_number: skNumber,
            },
            {
                preserveScroll: true,
                onSuccess: () => setActiveItem(null),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleDirectAcc = (item: KaprodiYudisiumItem) => {
        setSubmitting(true);
        router.post(
            `/kaprodi/yudisium/${item.nim}/sahkan`,
            {
                sk_number: item.skNumber ?? '',
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <KaprodiLayout activeMenu="yudisium" kaprodi={kaprodi} canvasClassName="bg-brand-canvas">
            <Head title="Yudisium & SKL" />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/kaprodi/beranda"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Yudisium &amp; Penetapan Hasil
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Periksa berkas &amp; transkrip akademik (bebas nilai E), isi IPK/SKS/predikat serta jadwalkan tanggal yudisium, lalu klik ACC Yudisium saat pelaksanaan selesai agar hasil terbit ke mahasiswa.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {/* Search Bar */}
                <form
                    onSubmit={handleSearch}
                    className="flex flex-col gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff]/70 p-3.5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div className="flex items-center gap-2 px-1 text-[12px] font-bold text-brand-navy">
                        <ShieldCheck className="h-4 w-4 text-brand-primary" />
                        <span>VERIFIKASI TRANSKRIP BEBAS NILAI E &amp; PENGESAHAN SK</span>
                    </div>

                    <div className="relative w-full sm:max-w-[320px]">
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

                {/* Daftar Pendaftar Yudisium */}
                <div className="space-y-4">
                    {items.map((item) => {
                        const badge = STATUS_BADGES[item.status];
                        return (
                            <article
                                key={item.nim}
                                className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)] sm:p-6"
                            >
                                <div className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                                    <div className="min-w-0 flex-1 space-y-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${badge.className}`}
                                            >
                                                {item.status === 'approved' ? (
                                                    <CheckCircle2 className="h-3 w-3" />
                                                ) : (
                                                    <Clock className="h-3 w-3" />
                                                )}
                                                <span>{badge.label}</span>
                                            </span>
                                            <span className="rounded-md bg-[#eef3ff] px-2.5 py-0.5 text-[10px] font-bold text-brand-primary">
                                                IPK {item.gpa} · {item.totalCredits} SKS
                                            </span>
                                            <span
                                                className={`rounded-md px-2.5 py-0.5 text-[10px] font-bold ${
                                                    item.hasGradeE
                                                        ? 'bg-rose-50 text-rose-700'
                                                        : 'bg-emerald-50 text-emerald-700'
                                                }`}
                                            >
                                                {item.hasGradeE ? 'Terdapat Nilai E' : 'Transkrip Bebas Nilai E'}
                                            </span>
                                        </div>

                                        <h2 className="font-display text-[19px] font-bold text-brand-navy">
                                            {item.studentName}{' '}
                                            <span className="text-[13px] font-medium text-[#6f7a91]">
                                                (NIM {item.nim} · Angk. {item.angkatan})
                                            </span>
                                        </h2>
                                        <p className="text-[13px] text-[#354666]">
                                            {item.thesisTitle}
                                        </p>

                                        <div className="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-[11px] text-[#5c6a84]">
                                            {item.gitRepoUrl && (
                                                <a
                                                    href={item.gitRepoUrl}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 font-semibold text-brand-primary hover:underline"
                                                >
                                                    <span>Repositori Proyek</span>
                                                    <ExternalLink className="h-3 w-3" />
                                                </a>
                                            )}
                                            <span>Diunggah: {item.submittedAt}</span>
                                        </div>

                                        {item.status === 'scheduled' && (
                                            <div className="mt-2 rounded-xl border border-indigo-200 bg-indigo-50/70 px-3.5 py-2.5 text-[12px] text-indigo-950">
                                                Terjadwal Yudisium:{' '}
                                                <span className="font-bold">{item.yudisiumDate}</span> · Predikat:{' '}
                                                <span className="font-bold">{item.predicate}</span> · Klik{' '}
                                                <span className="font-semibold">ACC Yudisium</span> setelah pelaksanaan selesai.
                                            </div>
                                        )}

                                        {item.status === 'approved' && (
                                            <div className="mt-2 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-[12px] text-emerald-900">
                                                <span className="font-bold">{item.skNumber}</span> · Predikat:{' '}
                                                <span className="font-bold">{item.predicate}</span> · Tanggal:{' '}
                                                {item.yudisiumDate}
                                            </div>
                                        )}
                                    </div>

                                    <div className="flex shrink-0 flex-wrap items-center gap-2.5">
                                        {item.status === 'approved' ? (
                                            <button
                                                type="button"
                                                onClick={() => openApprovalModal(item)}
                                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                                            >
                                                <Eye className="h-4 w-4 text-brand-primary" />
                                                <span>Lihat Berkas &amp; Hasil</span>
                                            </button>
                                        ) : item.status === 'scheduled' ? (
                                            <>
                                                <button
                                                    type="button"
                                                    onClick={() => openApprovalModal(item)}
                                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border border-[#cfdcf4] bg-white px-3.5 py-2 text-[12px] font-semibold text-brand-navy transition hover:bg-slate-50"
                                                >
                                                    <Eye className="h-4 w-4 text-brand-primary" />
                                                    <span>Periksa Berkas / Ubah Jadwal</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={submitting}
                                                    onClick={() => handleDirectAcc(item)}
                                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60"
                                                >
                                                    <CheckCircle2 className="h-4 w-4" />
                                                    <span>{submitting ? 'Memproses...' : 'ACC Yudisium'}</span>
                                                </button>
                                            </>
                                        ) : (
                                            <button
                                                type="button"
                                                onClick={() => openApprovalModal(item)}
                                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-sidebar"
                                            >
                                                <Calendar className="h-4 w-4" />
                                                <span>Verifikasi &amp; Jadwalkan Yudisium</span>
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            </div>

            {/* Modal Verifikasi & Penjadwalan Yudisium */}
            {activeItem && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4">
                    <form
                        onSubmit={handleScheduleSubmit}
                        className="max-h-[90vh] w-full max-w-[600px] overflow-y-auto rounded-[20px] border border-[#dce6fb] bg-white p-6 shadow-2xl"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3">
                            <div>
                                <h3 className="font-display text-[17px] font-bold text-brand-navy">
                                    {activeItem.status === 'approved'
                                        ? 'Detail Berkas & Hasil Yudisium'
                                        : 'Verifikasi Berkas & Penjadwalan Yudisium'}
                                </h3>
                                <p className="text-[12px] text-[#6f7a91]">
                                    {activeItem.studentName} (NIM {activeItem.nim}) · IPK {activeItem.gpa}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setActiveItem(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal yudisium"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="mt-4 max-h-[34vh] space-y-2 overflow-y-auto pr-1">
                            {activeItem.documents.map((doc) => (
                                <div
                                    key={`${doc.docKey ?? doc.label}-${doc.status}`}
                                    className="flex flex-col gap-2 rounded-xl border border-[#e3ecfc] bg-[#f8faff] px-3.5 py-2.5 text-[11px] sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="font-bold text-brand-navy">{doc.label}</p>
                                        <p className="mt-0.5 truncate text-emerald-700">{doc.status}</p>
                                    </div>
                                    {(doc.viewUrl || doc.downloadUrl) && (
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            {doc.viewUrl && (
                                                <a
                                                    href={doc.viewUrl}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-h-[30px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-primary transition hover:bg-[#eef4ff]"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                    <span>Lihat</span>
                                                </a>
                                            )}
                                            {doc.downloadUrl && (
                                                <a
                                                    href={doc.downloadUrl}
                                                    className="inline-flex min-h-[30px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-navy transition hover:bg-slate-50"
                                                >
                                                    <Download className="h-3.5 w-3.5 text-brand-primary" />
                                                    <span>Unduh</span>
                                                </a>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>

                        <label className="mt-4 flex items-start gap-2.5 rounded-xl border border-[#cfe0fa] bg-[#eef5ff] p-3 text-[12px] text-brand-navy">
                            <input
                                type="checkbox"
                                checked={transcriptVerified}
                                onChange={(e) => setTranscriptVerified(e.target.checked)}
                                className="mt-0.5 h-4 w-4 rounded border-brand-primary text-brand-primary"
                            />
                            <span className="font-semibold">
                                Saya telah memeriksa transkrip akademik secara menyeluruh dan memastikan mahasiswa bebas nilai E ({activeItem.totalCredits} SKS tuntas).
                            </span>
                        </label>

                        <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    IPK Akhir (0.00 – 4.00)
                                </span>
                                <input
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    max={4}
                                    step="0.01"
                                    required
                                    value={gpa}
                                    onKeyDown={handleScoreKeyDown}
                                    onChange={(e) => {
                                        const val = e.target.value.replace(',', '.');
                                        if (val === '' || (/^\d(?:\.\d{0,2})?$/.test(val) && Number(val) <= 4)) {
                                            setGpa(val);
                                        }
                                    }}
                                    placeholder="Contoh: 3.84"
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3 py-2.5 text-[12px] font-semibold text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                            </label>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Total SKS Lulus
                                </span>
                                <input
                                    type="number"
                                    inputMode="numeric"
                                    min={1}
                                    max={250}
                                    step={1}
                                    required
                                    value={totalCredits}
                                    onKeyDown={handleScoreKeyDown}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        if (val === '' || (/^\d{1,3}$/.test(val) && Number(val) <= 250)) {
                                            setTotalCredits(val);
                                        }
                                    }}
                                    placeholder="Contoh: 144"
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3 py-2.5 text-[12px] font-semibold text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                            </label>

                            <label className="block sm:col-span-2">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Predikat Kelulusan
                                </span>
                                <select
                                    value={predicate}
                                    onChange={(e) => setPredicate(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                >
                                    {predicates.map((p) => (
                                        <option key={p} value={p}>
                                            {p}
                                        </option>
                                    ))}
                                </select>
                            </label>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Tanggal Yudisium
                                </span>
                                <input
                                    type="date"
                                    required
                                    value={yudisiumDate}
                                    onChange={(e) => setYudisiumDate(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                                {yudisiumDate && (
                                    <p className="mt-1 text-[11px] font-medium text-brand-primary">
                                        Terformat: {formatDatePickerToIndonesian(yudisiumDate)}
                                    </p>
                                )}
                            </label>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Nomor SK Yudisium
                                </span>
                                <input
                                    type="text"
                                    value={skNumber}
                                    onChange={(e) => setSkNumber(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                            </label>
                        </div>

                        <FormErrorBanner errors={errors} className="mt-4" />

                        <div className="mt-5 flex justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => setActiveItem(null)}
                                className="inline-flex min-h-[40px] items-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy hover:bg-slate-50"
                            >
                                {activeItem.status === 'approved' ? 'Tutup' : 'Batal'}
                            </button>
                            {activeItem.status !== 'approved' && (
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white hover:bg-brand-sidebar disabled:opacity-60"
                                >
                                    <Calendar className="h-4 w-4" />
                                    <span>{submitting ? 'Menyimpan...' : 'Simpan Verifikasi & Jadwal Yudisium'}</span>
                                </button>
                            )}
                        </div>
                    </form>
                </div>
            )}
        </KaprodiLayout>
    );
}
