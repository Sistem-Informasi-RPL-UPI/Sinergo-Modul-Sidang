import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    CalendarPlus,
    CheckCircle2,
    Clock,
    Download,
    Eye,
    FileCheck,
    Lock,
    MoreVertical,
    Pencil,
    RotateCcw,
    Scale,
    Search,
    UserCheck,
    Users,
    X,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type {
    KaprodiLecturerLoad,
    KaprodiPlottingItem,
    KaprodiSummary,
    SharedPageProps,
} from '@/types';

interface PlottingErrorBag extends Record<string, string | undefined> {
    examiners?: string;
    supervisors?: string;
    verification?: string;
}

interface PlottingIndexProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    items: KaprodiPlottingItem[];
    lecturerLoads: KaprodiLecturerLoad[];
    stage: 'all' | 'sempro' | 'kelayakan' | 'sidang-akhir';
    search: string;
    errors?: PlottingErrorBag;
}

const STAGE_TABS = [
    { key: 'all' as const, label: 'Semua Tahap' },
    { key: 'sempro' as const, label: 'Seminar Proposal' },
    { key: 'kelayakan' as const, label: 'Sidang Kelayakan' },
    { key: 'sidang-akhir' as const, label: 'Sidang Akhir' },
] as const;

const STAGE_VISUAL_STYLES: Record<string, { row: string; badge: string }> = {
    sempro: {
        row: 'bg-sky-50/45 hover:bg-sky-100/60',
        badge: 'border border-sky-200 bg-sky-100 text-sky-800',
    },
    kelayakan: {
        row: 'bg-amber-50/45 hover:bg-amber-100/60',
        badge: 'border border-amber-200 bg-amber-100 text-amber-800',
    },
    'sidang-akhir': {
        row: 'bg-indigo-50/45 hover:bg-indigo-100/60',
        badge: 'border border-indigo-200 bg-indigo-100 text-indigo-800',
    },
};

const STATUS_BADGES: Record<string, { label: string; className: string }> = {
    pending_verification: {
        label: 'Perlu Verifikasi Berkas',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    revision_needed: {
        label: 'Dikembalikan ke Mahasiswa',
        className: 'border-rose-200 bg-rose-50 text-rose-700',
    },
    ready_plotting: {
        label: 'Siap Plotting Penguji',
        className: 'border-sky-200 bg-sky-50 text-sky-800',
    },
    plotted: {
        label: 'Terplotting · Siap Jadwal',
        className: 'border-indigo-200 bg-indigo-50 text-indigo-800',
    },
    scheduled: {
        label: 'Sudah Dijadwalkan',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    awaiting_revision: {
        label: 'Menunggu Revisi Mahasiswa',
        className: 'border-amber-200 bg-amber-50 text-amber-800',
    },
    completed: {
        label: 'Selesai / Lulus',
        className: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    failed: {
        label: 'Tidak Lulus / Uji Ulang',
        className: 'border-rose-200 bg-rose-50 text-rose-700',
    },
};

export default function Index({
    kaprodi,
    items,
    lecturerLoads,
    stage,
    search,
    flash,
    errors,
}: PlottingIndexProps) {
    const [query, setQuery] = useState(search);
    const [verifyTarget, setVerifyTarget] = useState<KaprodiPlottingItem | null>(null);
    const [verifyReadOnly, setVerifyReadOnly] = useState(false);
    const [verifyNote, setVerifyNote] = useState('');
    const [plotTarget, setPlotTarget] = useState<KaprodiPlottingItem | null>(null);
    const [examiner1, setExaminer1] = useState('');
    const [examiner2, setExaminer2] = useState('');
    const [examiner3, setExaminer3] = useState('');
    const [supervisorTarget, setSupervisorTarget] = useState<KaprodiPlottingItem | null>(null);
    const [supervisor1, setSupervisor1] = useState('');
    const [supervisor2, setSupervisor2] = useState('');
    const [skNumber, setSkNumber] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [nextStepPrompt, setNextStepPrompt] = useState<{
        type: 'plot' | 'schedule';
        item: KaprodiPlottingItem;
    } | null>(null);
    const [supervisorNextStep, setSupervisorNextStep] = useState<KaprodiPlottingItem | null>(null);
    const [menuAnchor, setMenuAnchor] = useState<{
        item: KaprodiPlottingItem;
        top: number;
        right: number;
    } | null>(null);

    const handleSearch = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.get(
            '/kaprodi/plotting',
            {
                ...(stage !== 'all' ? { stage } : {}),
                ...(query.trim() !== '' ? { q: query.trim() } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const openVerifyModal = (item: KaprodiPlottingItem, readOnly = false) => {
        setMenuAnchor(null);
        setVerifyReadOnly(readOnly);
        setVerifyTarget(item);
        setVerifyNote(
            item.verificationNote ||
                'Kelengkapan dokumen syarat pendaftaran dan ambang Turnitin telah diperiksa sesuai ketentuan Prodi RPL.',
        );
    };

    const openPlotModal = (item: KaprodiPlottingItem) => {
        setMenuAnchor(null);
        const eligible = lecturerLoads.filter(
            (l) => !item.supervisors.includes(l.name),
        );
        setPlotTarget(item);
        setExaminer1(item.examiners[0] ?? eligible[0]?.name ?? '');
        setExaminer2(item.examiners[1] ?? eligible[1]?.name ?? '');
        setExaminer3(item.examiners[2] ?? eligible[2]?.name ?? '');
    };

    const openSupervisorModal = (item: KaprodiPlottingItem) => {
        setMenuAnchor(null);
        setSupervisorTarget(item);
        setSupervisor1(item.supervisors[0] ?? lecturerLoads[0]?.name ?? '');
        setSupervisor2(item.supervisors[1] ?? lecturerLoads[1]?.name ?? '');
        setSkNumber(item.supervisorSkNumber ?? `SK/46${item.nim.slice(-1)}/UN40.C7/KM/2025`);
    };

    const getRowActions = (item: KaprodiPlottingItem) => {
        const isEvaluated =
            Boolean(item.hasEvaluations) ||
            ['awaiting_revision', 'completed', 'failed'].includes(item.status);
        const needsVerification =
            item.status === 'pending_verification' || item.status === 'revision_needed';
        const needsPlotting = item.status === 'ready_plotting';
        const needsScheduling = item.status === 'plotted' && !isEvaluated;
        const needsSupervisors =
            item.stage === 'sempro' &&
            item.status === 'completed' &&
            !item.supervisorSkNumber;

        const canInspectDocuments = !needsVerification;
        const canReviseVerification =
            (item.status === 'ready_plotting' || item.status === 'plotted') &&
            !isEvaluated;
        const canReviseExaminers =
            (item.status === 'plotted' || item.status === 'scheduled') &&
            !isEvaluated;
        const canReviseSupervisors =
            item.stage === 'sempro' &&
            item.status === 'completed' &&
            Boolean(item.supervisorSkNumber);

        return {
            isEvaluated,
            needsVerification,
            needsPlotting,
            needsScheduling,
            needsSupervisors,
            canInspectDocuments,
            canReviseVerification,
            canReviseExaminers,
            canReviseSupervisors,
            hasSecondaryActions:
                canInspectDocuments ||
                canReviseVerification ||
                canReviseExaminers ||
                canReviseSupervisors,
        };
    };

    const handleSupervisorSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!supervisorTarget) return;
        const completedItem = supervisorTarget;
        setSubmitting(true);
        router.post(
            `/kaprodi/plotting/sempro/${supervisorTarget.nim}/pembimbing`,
            {
                supervisor_1: supervisor1,
                supervisor_2: supervisor2,
                sk_number: skNumber,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSupervisorTarget(null);
                    setSupervisorNextStep(completedItem);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleVerifySubmit = (decision: 'approved' | 'rejected') => {
        if (!verifyTarget) return;
        const completedItem = verifyTarget;
        setSubmitting(true);
        router.post(
            `/kaprodi/plotting/${verifyTarget.stage}/${verifyTarget.nim}/verifikasi`,
            { decision, note: verifyNote },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setVerifyTarget(null);
                    if (decision === 'approved') {
                        setNextStepPrompt({ type: 'plot', item: completedItem });
                    }
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handlePlotSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!plotTarget) return;
        const completedItem = plotTarget;
        setSubmitting(true);
        router.post(
            `/kaprodi/plotting/${plotTarget.stage}/${plotTarget.nim}/penguji`,
            {
                examiner_1: examiner1,
                examiner_2: examiner2,
                ...(plotTarget.stage !== 'sempro' ? { examiner_3: examiner3 } : {}),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPlotTarget(null);
                    if (!completedItem.scheduleId) {
                        setNextStepPrompt({ type: 'schedule', item: completedItem });
                    }
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <KaprodiLayout activeMenu="plotting" kaprodi={kaprodi} canvasClassName="bg-brand-canvas">
            <Head title="Verifikasi & Plotting Penguji" />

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
                        Verifikasi Berkas &amp; Plotting Dewan Penguji
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Rekap berkas pendaftar lintas tahap, validasi persyaratan, serta tetapkan Dewan Penguji secara merata tanpa menabrak Dosen Pembimbing mahasiswa.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {/* Pemerataan Beban Menguji (COUNT) */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)]">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1fa] pb-3">
                        <div className="flex items-center gap-2">
                            <Scale className="h-4 w-4 text-brand-primary" />
                            <h2 className="font-display text-[15px] font-bold text-brand-navy">
                                Rekap Beban Menguji Dosen (Pemerataan COUNT)
                            </h2>
                        </div>
                        <span className="text-[11px] text-[#6f7a91]">
                            Menampilkan total penugasan aktif semester berjalan
                        </span>
                    </div>

                    <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        {lecturerLoads.map((lecturer) => (
                            <div
                                key={lecturer.nip}
                                className="flex items-center justify-between gap-3 rounded-xl border border-[#e6eefc] bg-[#f8faff] px-3.5 py-2.5"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-[12px] font-bold text-brand-navy">
                                        {lecturer.name}
                                    </p>
                                    <p className="truncate text-[11px] text-[#6f7a91]">
                                        {lecturer.expertise}
                                    </p>
                                </div>
                                <span className="shrink-0 rounded-full border border-[#cfe0fa] bg-white px-2.5 py-1 text-[11px] font-bold text-brand-primary">
                                    {lecturer.examinerCount} ujian
                                </span>
                            </div>
                        ))}
                    </div>
                </section>

                {/* Filter Tabs + Search */}
                <div className="flex flex-col gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff]/70 p-3.5 xl:flex-row xl:items-center xl:justify-between">
                    <div className="flex flex-wrap gap-1.5">
                        {STAGE_TABS.map((tab) => {
                            const active = stage === tab.key;
                            return (
                                <Link
                                    key={tab.key}
                                    href={tab.key === 'all' ? '/kaprodi/plotting' : `/kaprodi/plotting?stage=${tab.key}`}
                                    className={`rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition ${
                                        active
                                            ? 'bg-brand-navy text-white shadow-2xs'
                                            : 'bg-white text-[#5c6a84] hover:text-brand-navy'
                                    }`}
                                >
                                    {tab.label}
                                </Link>
                            );
                        })}
                    </div>

                    <form onSubmit={handleSearch} className="relative w-full xl:max-w-[320px]">
                        <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7e8ca6]" />
                        <input
                            type="search"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari nama mahasiswa atau NIM..."
                            className="w-full rounded-full border border-[#c8daf8] bg-white py-2 pl-10 pr-4 text-[12px] text-brand-navy placeholder:text-[#8b98b1] focus:border-brand-primary focus:outline-none"
                        />
                    </form>
                </div>

                {/* Tabel Pendaftar */}
                <section className="overflow-hidden rounded-[20px] border border-[#d9e5fa] bg-white shadow-[0_8px_22px_rgba(11,42,76,0.05)]">
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[880px] text-left">
                            <thead>
                                <tr className="bg-brand-primary text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                                    <th className="px-6 py-3.5">Mahasiswa</th>
                                    <th className="px-4 py-3.5">Tahap &amp; Judul</th>
                                    <th className="px-4 py-3.5">Pembimbing</th>
                                    <th className="px-4 py-3.5">Dewan Penguji</th>
                                    <th className="px-4 py-3.5">Status</th>
                                    <th className="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#e6eefc] text-[12px]">
                                {items.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-6 py-10 text-center text-[#6f7a91]">
                                            Tidak ada data pendaftaran yang sesuai dengan filter saat ini.
                                        </td>
                                    </tr>
                                ) : (
                                    items.map((item) => {
                                        const badge = STATUS_BADGES[item.status] ?? {
                                            label: item.status,
                                            className: 'border-slate-200 bg-slate-50 text-slate-700',
                                        };
                                        const actions = getRowActions(item);
                                        const isMenuOpen = menuAnchor?.item.id === item.id;
                                        const stageStyle = STAGE_VISUAL_STYLES[item.stage] ?? {
                                            row: 'bg-white hover:bg-[#f7faff]',
                                            badge: 'border border-[#d8e3fb] bg-[#eef3ff] text-brand-primary',
                                        };
                                        return (
                                            <tr key={item.id} className={`align-top transition ${stageStyle.row}`}>
                                                <td className="px-6 py-4">
                                                    <p className="font-bold text-brand-navy">
                                                        {item.studentName}
                                                    </p>
                                                    <p className="mt-0.5 text-[11px] text-[#6f7a91]">
                                                        NIM {item.nim} · Angk. {item.angkatan}
                                                    </p>
                                                </td>
                                                <td className="max-w-[260px] px-4 py-4">
                                                    <span
                                                        className={`inline-block rounded-md px-2 py-0.5 text-[10px] font-bold ${stageStyle.badge}`}
                                                    >
                                                        {item.stageLabel} · {item.thesisTrack}
                                                    </span>
                                                    <p className="mt-1.5 font-semibold leading-snug text-[#14213d]">
                                                        {item.thesisTitle}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-4 text-[11px] text-[#415172]">
                                                    {item.supervisors.map((sup, i) => (
                                                        <p key={sup}>
                                                            <span className="font-semibold text-brand-navy">
                                                                P{i + 1}:
                                                            </span>{' '}
                                                            {sup}
                                                        </p>
                                                    ))}
                                                    {item.supervisorSkNumber && (
                                                        <span className="mt-1 inline-block rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                            {item.supervisorSkNumber}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-4 text-[11px] text-[#415172]">
                                                    {item.examiners.length === 0 ? (
                                                        <span className="italic text-[#8b98b1]">
                                                            Belum ditetapkan
                                                        </span>
                                                    ) : (
                                                        item.examiners.map((ex, i) => (
                                                            <p key={ex}>
                                                                <span className="font-semibold text-brand-primary">
                                                                    U{i + 1}:
                                                                </span>{' '}
                                                                {ex}
                                                            </p>
                                                        ))
                                                    )}
                                                </td>
                                                <td className="px-4 py-4 whitespace-nowrap">
                                                    <span
                                                        className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-semibold ${badge.className}`}
                                                    >
                                                        {item.status === 'scheduled' ? (
                                                            <CheckCircle2 className="h-3 w-3" />
                                                        ) : (
                                                            <Clock className="h-3 w-3" />
                                                        )}
                                                        <span>{badge.label}</span>
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4 text-right whitespace-nowrap">
                                                    <div className="flex items-center justify-end gap-1.5">
                                                        {actions.needsVerification ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => openVerifyModal(item, false)}
                                                                className="inline-flex min-h-[34px] items-center gap-1.5 rounded-lg border border-[#cfdcf4] bg-white px-3 py-1.5 text-[11px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                                            >
                                                                <FileCheck className="h-3.5 w-3.5 text-brand-primary" />
                                                                <span>Verifikasi Berkas</span>
                                                            </button>
                                                        ) : actions.needsPlotting ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => openPlotModal(item)}
                                                                className="inline-flex min-h-[34px] items-center gap-1.5 rounded-lg bg-brand-navy px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-brand-primary"
                                                            >
                                                                <Users className="h-3.5 w-3.5" />
                                                                <span>Plot Penguji</span>
                                                            </button>
                                                        ) : actions.needsScheduling ? (
                                                            <Link
                                                                href={`/kaprodi/jadwal?item_id=${item.id}`}
                                                                className="inline-flex min-h-[34px] items-center gap-1.5 rounded-lg bg-brand-primary px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-brand-navy"
                                                            >
                                                                <CalendarPlus className="h-3.5 w-3.5" />
                                                                <span>Atur Jadwal</span>
                                                                <ArrowRight className="h-3.5 w-3.5" />
                                                            </Link>
                                                        ) : actions.needsSupervisors ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => openSupervisorModal(item)}
                                                                className="inline-flex min-h-[34px] items-center gap-1.5 rounded-lg border border-brand-sky-border bg-[#f4f8ff] px-3 py-1.5 text-[11px] font-semibold text-brand-primary transition hover:bg-[#e6efff]"
                                                            >
                                                                <UserCheck className="h-3.5 w-3.5" />
                                                                <span>Tetapkan Pembimbing &amp; SK</span>
                                                            </button>
                                                        ) : (
                                                            <span
                                                                className={`inline-flex min-h-[34px] items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-[11px] font-semibold ${
                                                                    actions.isEvaluated
                                                                        ? 'border-slate-200 bg-slate-50 text-slate-600'
                                                                        : 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                                                }`}
                                                            >
                                                                {actions.isEvaluated ? (
                                                                    <>
                                                                        <Lock className="h-3.5 w-3.5" />
                                                                        <span>Terkunci · Sudah Dinilai</span>
                                                                    </>
                                                                ) : (
                                                                    <>
                                                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                                                        <span>Sudah Dijadwalkan</span>
                                                                    </>
                                                                )}
                                                            </span>
                                                        )}

                                                        {actions.hasSecondaryActions && (
                                                            <button
                                                                type="button"
                                                                aria-label={`Opsi revisi & detail untuk ${item.studentName}`}
                                                                aria-expanded={isMenuOpen}
                                                                onClick={(e) => {
                                                                    if (isMenuOpen) {
                                                                        setMenuAnchor(null);
                                                                        return;
                                                                    }
                                                                    const rect = e.currentTarget.getBoundingClientRect();
                                                                    const top = Math.min(rect.bottom + 6, window.innerHeight - 200);
                                                                    const right = Math.max(16, window.innerWidth - rect.right);
                                                                    setMenuAnchor({ item, top, right });
                                                                }}
                                                                className="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-lg border border-[#cfdcf4] bg-white text-[#4f5d78] transition hover:bg-[#f4f7ff] hover:text-brand-navy"
                                                            >
                                                                <MoreVertical className="h-4 w-4" />
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {/* Popover Menu Opsi Revisi & Audit */}
            {menuAnchor && (() => {
                const menuActions = getRowActions(menuAnchor.item);
                return (
                    <>
                        <div
                            className="fixed inset-0 z-40"
                            onClick={() => setMenuAnchor(null)}
                            aria-hidden="true"
                        />
                        <div
                            style={{ top: menuAnchor.top, right: menuAnchor.right }}
                            role="menu"
                            className="fixed z-50 w-56 rounded-[14px] border border-[#dce6fb] bg-white p-1.5 shadow-[0_14px_34px_rgba(11,42,76,0.16)]"
                        >
                            {menuActions.canInspectDocuments && (
                                <button
                                    type="button"
                                    role="menuitem"
                                    onClick={() => openVerifyModal(menuAnchor.item, true)}
                                    className="flex w-full items-center gap-2 rounded-[10px] px-3 py-2 text-left text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                >
                                    <Eye className="h-3.5 w-3.5 text-brand-primary" />
                                    <span>Lihat Berkas</span>
                                </button>
                            )}
                            {menuActions.canReviseVerification && (
                                <button
                                    type="button"
                                    role="menuitem"
                                    onClick={() => openVerifyModal(menuAnchor.item, false)}
                                    className="flex w-full items-center gap-2 rounded-[10px] px-3 py-2 text-left text-[12px] font-semibold text-amber-700 transition hover:bg-amber-50"
                                >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                    <span>Tinjau Ulang Berkas</span>
                                </button>
                            )}
                            {menuActions.canReviseExaminers && (
                                <button
                                    type="button"
                                    role="menuitem"
                                    onClick={() => openPlotModal(menuAnchor.item)}
                                    className="flex w-full items-center gap-2 rounded-[10px] px-3 py-2 text-left text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                >
                                    <Pencil className="h-3.5 w-3.5 text-brand-primary" />
                                    <span>Revisi Penguji</span>
                                </button>
                            )}
                            {menuActions.canReviseSupervisors && (
                                <button
                                    type="button"
                                    role="menuitem"
                                    onClick={() => openSupervisorModal(menuAnchor.item)}
                                    className="flex w-full items-center gap-2 rounded-[10px] px-3 py-2 text-left text-[12px] font-semibold text-brand-navy transition hover:bg-[#f4f7ff]"
                                >
                                    <UserCheck className="h-3.5 w-3.5 text-brand-primary" />
                                    <span>Revisi Pembimbing &amp; SK</span>
                                </button>
                            )}
                        </div>
                    </>
                );
            })()}

            {/* Modal Verifikasi Berkas */}
            {verifyTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4">
                    <div className="w-full max-w-[540px] rounded-[20px] border border-[#dce6fb] bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3">
                            <div>
                                <h3 className="font-display text-[17px] font-bold text-brand-navy">
                                    {verifyReadOnly
                                        ? 'Detail Berkas Pendaftaran'
                                        : 'Verifikasi Berkas Pendaftaran'}
                                </h3>
                                <p className="text-[12px] text-[#6f7a91]">
                                    {verifyTarget.studentName} (NIM {verifyTarget.nim}) · {verifyTarget.stageLabel}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setVerifyTarget(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal verifikasi"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="mt-4 max-h-[45vh] space-y-2.5 overflow-y-auto pr-1">
                            {verifyTarget.documents.map((doc) => (
                                <div
                                    key={`${doc.docKey ?? doc.label}-${doc.info}`}
                                    className="flex flex-col gap-2 rounded-xl border border-[#e3ecfc] bg-[#f8faff] px-3.5 py-2.5 text-[12px] sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="font-semibold text-brand-navy">{doc.label}</p>
                                        <p className="mt-0.5 truncate text-[11px] font-medium text-emerald-700">
                                            {doc.info}
                                        </p>
                                    </div>
                                    {(doc.viewUrl || doc.downloadUrl) && (
                                        <div className="flex shrink-0 items-center gap-1.5">
                                            {doc.viewUrl && (
                                                <a
                                                    href={doc.viewUrl}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-h-[32px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-primary transition hover:bg-[#eef4ff]"
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                    <span>Lihat</span>
                                                </a>
                                            )}
                                            {doc.downloadUrl && (
                                                <a
                                                    href={doc.downloadUrl}
                                                    className="inline-flex min-h-[32px] items-center gap-1 rounded-lg border border-[#cfdcf4] bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-navy transition hover:bg-slate-50"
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

                        {!verifyReadOnly &&
                            verifyTarget.status !== 'pending_verification' &&
                            verifyTarget.status !== 'revision_needed' && (
                                <div className="mt-4 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900">
                                    <AlertTriangle className="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-700" />
                                    <span>
                                        Berkas ini sudah diverifikasi. Memilih{' '}
                                        <strong>Kembalikan Berkas</strong> akan mereset plotting
                                        penguji yang belum menilai dan meminta mahasiswa mengunggah ulang.
                                    </span>
                                </div>
                            )}

                        <label className="mt-4 block">
                            <span className="text-[12px] font-bold text-brand-navy">
                                Catatan Verifikasi Prodi
                            </span>
                            <textarea
                                rows={3}
                                readOnly={verifyReadOnly}
                                disabled={verifyReadOnly}
                                value={verifyNote}
                                onChange={(e) => setVerifyNote(e.target.value)}
                                className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] p-3 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50 disabled:text-slate-600"
                            />
                        </label>

                        <div className="mt-5 flex flex-wrap justify-end gap-2.5">
                            {verifyReadOnly ? (
                                <button
                                    type="button"
                                    onClick={() => setVerifyTarget(null)}
                                    className="inline-flex min-h-[40px] items-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy hover:bg-slate-50"
                                >
                                    Tutup
                                </button>
                            ) : (
                                <>
                                    <FormErrorBanner errors={errors} className="w-full" />
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={() => handleVerifySubmit('rejected')}
                                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border border-rose-200 bg-white px-4 py-2 text-[12px] font-semibold text-rose-700 hover:bg-rose-50 disabled:opacity-60"
                                    >
                                        <RotateCcw className="h-3.5 w-3.5" />
                                        <span>Kembalikan Berkas</span>
                                    </button>
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={() => handleVerifySubmit('approved')}
                                        className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                                    >
                                        <CheckCircle2 className="h-3.5 w-3.5" />
                                        <span>Setujui &amp; Lanjut Plotting</span>
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Modal Plotting Dewan Penguji */}
            {plotTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4">
                    <form
                        onSubmit={handlePlotSubmit}
                        className="w-full max-w-[540px] rounded-[20px] border border-[#dce6fb] bg-white p-6 shadow-2xl"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3">
                            <div>
                                <h3 className="font-display text-[17px] font-bold text-brand-navy">
                                    {plotTarget.examiners.length > 0
                                        ? 'Revisi Dewan Penguji'
                                        : 'Tetapkan Dewan Penguji'}
                                </h3>
                                <p className="text-[12px] text-[#6f7a91]">
                                    {plotTarget.studentName} (NIM {plotTarget.nim}) · {plotTarget.stageLabel}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setPlotTarget(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal plotting"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        {plotTarget.examiners.length > 0 && (
                            <div className="mt-4 flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50 p-3 text-[11px] text-sky-900">
                                <AlertTriangle className="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-700" />
                                <span>
                                    Revisi Dewan Penguji hanya diizinkan sebelum ada penguji yang mengunci penilaian.
                                </span>
                            </div>
                        )}

                        <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900">
                            <p className="font-bold">Pembimbing Mahasiswa (Dilarang Menjadi Penguji):</p>
                            <p className="mt-0.5">{plotTarget.supervisors.join(' · ')}</p>
                        </div>

                        <div className="mt-4 space-y-3">
                            {[
                                { label: 'Dewan Penguji I', value: examiner1, setter: setExaminer1 },
                                { label: 'Dewan Penguji II', value: examiner2, setter: setExaminer2 },
                                ...(plotTarget.stage !== 'sempro'
                                    ? [{ label: 'Dewan Penguji III', value: examiner3, setter: setExaminer3 }]
                                    : []),
                            ].map((slot) => (
                                <label key={slot.label} className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        {slot.label}
                                    </span>
                                    <select
                                        value={slot.value}
                                        onChange={(e) => slot.setter(e.target.value)}
                                        className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    >
                                        {lecturerLoads.map((l) => {
                                            const isSupervisor = plotTarget.supervisors.includes(l.name);
                                            return (
                                                <option
                                                    key={l.nip}
                                                    value={l.name}
                                                    disabled={isSupervisor}
                                                >
                                                    {l.name} ({l.examinerCount} ujian)
                                                    {isSupervisor ? ' — [Pembimbing]' : ''}
                                                </option>
                                            );
                                        })}
                                    </select>
                                </label>
                            ))}
                        </div>

                        <FormErrorBanner errors={errors} className="mt-4" />

                        <div className="mt-5 flex justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => setPlotTarget(null)}
                                className="inline-flex min-h-[40px] items-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white hover:bg-brand-sidebar disabled:opacity-60"
                            >
                                <UserCheck className="h-4 w-4" />
                                <span>{submitting ? 'Menyimpan...' : 'Simpan Dewan Penguji'}</span>
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Modal Penetapan Pembimbing & Nomor SK (Pasca-Sempro) */}
            {supervisorTarget && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4">
                    <form
                        onSubmit={handleSupervisorSubmit}
                        className="w-full max-w-[540px] rounded-[20px] border border-[#dce6fb] bg-white p-6 shadow-2xl"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-[#edf1fa] pb-3">
                            <div>
                                <h3 className="font-display text-[17px] font-bold text-brand-navy">
                                    Tetapkan Pembimbing &amp; SK Pembimbing
                                </h3>
                                <p className="text-[12px] text-[#6f7a91]">
                                    {supervisorTarget.studentName} (NIM {supervisorTarget.nim}) · Pasca-Sempro
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSupervisorTarget(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup modal pembimbing"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-3">
                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Pembimbing I
                                </span>
                                <select
                                    value={supervisor1}
                                    onChange={(e) => setSupervisor1(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                >
                                    {lecturerLoads.map((l) => (
                                        <option key={l.nip} value={l.name}>
                                            {l.name} ({l.supervisorCount} bimbingan)
                                        </option>
                                    ))}
                                </select>
                            </label>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Pembimbing II
                                </span>
                                <select
                                    value={supervisor2}
                                    onChange={(e) => setSupervisor2(e.target.value)}
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                >
                                    {lecturerLoads.map((l) => (
                                        <option key={l.nip} value={l.name}>
                                            {l.name} ({l.supervisorCount} bimbingan)
                                        </option>
                                    ))}
                                </select>
                            </label>

                            <label className="block">
                                <span className="text-[12px] font-bold text-brand-navy">
                                    Nomor SK Pembimbing
                                </span>
                                <input
                                    type="text"
                                    value={skNumber}
                                    onChange={(e) => setSkNumber(e.target.value)}
                                    placeholder="Contoh: SK/461/UN40.C7/KM/2025"
                                    className="mt-1 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                />
                            </label>
                        </div>

                        <FormErrorBanner errors={errors} className="mt-4" />

                        <div className="mt-5 flex justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => setSupervisorTarget(null)}
                                className="inline-flex min-h-[40px] items-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] bg-[#2b9b71] px-4 py-2 text-[12px] font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <CheckCircle2 className="h-4 w-4" />
                                <span>
                                    {submitting ? 'Menyimpan...' : 'Terbitkan SK Pembimbing'}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Modal Panduan Lanjut ke Tahap Berikutnya */}
            {nextStepPrompt && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
                    <div
                        role="dialog"
                        aria-modal="true"
                        className="w-full max-w-[460px] rounded-[22px] border border-[#dce6fb] bg-white p-5 shadow-2xl sm:p-6"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <div className="flex items-start gap-3">
                                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-600">
                                    <CheckCircle2 className="h-5 w-5" />
                                </span>
                                <div>
                                    <span
                                        className={`inline-block rounded-md px-2 py-0.5 text-[10px] font-bold ${
                                            STAGE_VISUAL_STYLES[nextStepPrompt.item.stage]?.badge ??
                                            'border border-[#d8e3fb] bg-[#eef3ff] text-brand-primary'
                                        }`}
                                    >
                                        {nextStepPrompt.item.stageLabel} · {nextStepPrompt.item.thesisTrack}
                                    </span>
                                    <h3 className="mt-1.5 font-display text-[17px] font-bold text-brand-navy">
                                        {nextStepPrompt.type === 'plot'
                                            ? 'Berkas Disetujui — Lanjut Plot Penguji'
                                            : 'Penguji Ditetapkan — Lanjut Atur Jadwal'}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setNextStepPrompt(null)}
                                className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100"
                                aria-label="Tutup panduan tahap berikutnya"
                            >
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <div className="mt-4 rounded-[14px] border border-[#e3ecfc] bg-[#f7faff] p-3.5 text-[12px]">
                            <p className="font-bold text-brand-navy">
                                {nextStepPrompt.item.studentName}{' '}
                                <span className="font-medium text-[#6f7a91]">
                                    (NIM {nextStepPrompt.item.nim})
                                </span>
                            </p>
                            <p className="mt-1.5 leading-relaxed text-[#4f5d78]">
                                {nextStepPrompt.type === 'plot'
                                    ? 'Kelengkapan berkas pendaftaran telah disetujui. Segera tetapkan dewan penguji agar mahasiswa ini masuk ke tahap penjadwalan sidang.'
                                    : 'Dewan penguji telah berhasil ditetapkan. Lanjutkan ke halaman Atur Jadwal untuk menentukan hari, tanggal, jam, dan ruang pelaksanaan.'}
                            </p>
                        </div>

                        <div className="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                onClick={() => setNextStepPrompt(null)}
                                className="inline-flex min-h-[40px] items-center justify-center rounded-[10px] border border-[#cfdcf4] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy hover:bg-slate-50"
                            >
                                Nanti Saja
                            </button>
                            {nextStepPrompt.type === 'plot' ? (
                                <button
                                    type="button"
                                    onClick={() => {
                                        const target = nextStepPrompt.item;
                                        setNextStepPrompt(null);
                                        openPlotModal(target);
                                    }}
                                    className="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-[10px] bg-brand-navy px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-primary"
                                >
                                    <Users className="h-4 w-4" />
                                    <span>Plot Penguji Sekarang</span>
                                    <ArrowRight className="h-4 w-4" />
                                </button>
                            ) : (
                                <Link
                                    href={`/kaprodi/jadwal?item_id=${nextStepPrompt.item.id}`}
                                    className="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-[10px] bg-brand-primary px-4 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-navy"
                                >
                                    <CalendarPlus className="h-4 w-4" />
                                    <span>Atur Jadwal Sekarang</span>
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            )}
                        </div>
                    </div>
                </div>
            )}
            <NextStepModal
                open={supervisorNextStep !== null}
                onClose={() => setSupervisorNextStep(null)}
                badge="Pembimbing Ditetapkan"
                title="Pembimbing Ditetapkan — SK Siap Diproses Staff"
                description={
                    supervisorNextStep
                        ? `Pembimbing untuk ${supervisorNextStep.studentName} (NIM ${supervisorNextStep.nim}) telah ditetapkan. Staff Kaprodi kini dapat membuat draft kolektif SK Pembimbing untuk tanda tangan basah sebelum disahkan di menu SK & Surat Tugas.`
                        : ''
                }
                primaryAction={{ label: 'Ke Halaman SK & Surat Tugas', href: '/kaprodi/surat' }}
                secondaryLabel="Tutup"
            />
        </KaprodiLayout>
    );
}
