import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    CalendarPlus,
    CheckCircle2,
    Clock,
    Globe,
    MapPin,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import FormErrorBanner from '@/Components/FormErrorBanner';
import NextStepModal from '@/Components/NextStepModal';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type {
    KaprodiPlottingItem,
    KaprodiScheduleItem,
    KaprodiSummary,
    SharedPageProps,
} from '@/types';

interface JadwalKaprodiProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    schedules: KaprodiScheduleItem[];
    unscheduledItems: KaprodiPlottingItem[];
    rooms: string[];
    timeSlotsKelayakan: string[];
    timeSlotsAkhir: string[];
    stageFilter: string;
    roomFilter: string;
    initialItemId?: string;
    errors?: Record<string, string>;
}

const STAGE_BADGE_STYLES: Record<string, string> = {
    sempro: 'border border-sky-200 bg-sky-100 text-sky-800',
    kelayakan: 'border border-amber-200 bg-amber-100 text-amber-800',
    'sidang-akhir': 'border border-indigo-200 bg-indigo-100 text-indigo-800',
};

const MANUAL_ROOM_OPTION = '__manual__';

function formatDatePickerToIndonesian(isoDate: string): string {
    if (!isoDate) return '';
    const parsed = new Date(`${isoDate}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) return isoDate;
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const dayName = days[parsed.getDay()];
    const dayNum = String(parsed.getDate()).padStart(2, '0');
    const monthName = months[parsed.getMonth()];
    return `${dayName}, ${dayNum} ${monthName} ${parsed.getFullYear()}`;
}

export default function Index({
    kaprodi,
    schedules,
    unscheduledItems,
    rooms,
    stageFilter,
    roomFilter,
    initialItemId = '',
    flash,
    errors,
}: JadwalKaprodiProps) {
    const matchedInitialItem =
        initialItemId !== ''
            ? unscheduledItems.find((item) => item.id === initialItemId) ?? null
            : null;
    const [selectedItemId, setSelectedItemId] = useState(() => matchedInitialItem?.id ?? '');
    const [isoDate, setIsoDate] = useState('');
    const [dateLabel, setDateLabel] = useState('');
    const [startTime, setStartTime] = useState('08:30');
    const [endTime, setEndTime] = useState(() =>
        matchedInitialItem?.stage === 'sidang-akhir' ? '09:30' : '10:00',
    );
    const [roomOption, setRoomOption] = useState('');
    const [manualRoomName, setManualRoomName] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [scheduledModalInfo, setScheduledModalInfo] = useState<string | null>(null);

    const selectedItem = useMemo(
        () => unscheduledItems.find((item) => item.id === selectedItemId) ?? null,
        [unscheduledItems, selectedItemId],
    );

    const isTimeRangeValid = Boolean(startTime && endTime && endTime > startTime);
    const timeSlot = isTimeRangeValid
        ? `${startTime.replace(':', '.')} - ${endTime.replace(':', '.')} WIB`
        : '';

    const roomName =
        roomOption === MANUAL_ROOM_OPTION ? manualRoomName.trim() : roomOption;

    const getExaminerConflictForSlot = (slot: string): string | null => {
        if (!selectedItem || !dateLabel || !slot) return null;
        for (const existing of schedules) {
            if (existing.dateLabel !== dateLabel || existing.timeSlot !== slot) continue;
            const collided = selectedItem.examiners.filter((ex) =>
                existing.examiners.includes(ex),
            );
            if (collided.length > 0) {
                return `Bentrok Penguji: ${collided.join(', ')} sudah menguji ${existing.studentName} di ${existing.roomName}`;
            }
        }
        return null;
    };

    const getRoomConflictForSlot = (room: string, slot: string): KaprodiScheduleItem | null => {
        if (!dateLabel || !slot || !room) return null;
        return (
            schedules.find(
                (existing) =>
                    existing.dateLabel === dateLabel &&
                    existing.timeSlot === slot &&
                    existing.roomName.toLowerCase() === room.toLowerCase(),
            ) ?? null
        );
    };

    const activeExaminerConflict = getExaminerConflictForSlot(timeSlot);
    const activeRoomConflict = getRoomConflictForSlot(roomName, timeSlot);
    const hasConflict = Boolean(activeExaminerConflict || activeRoomConflict);
    const isFormComplete = Boolean(
        selectedItem && dateLabel && isTimeRangeValid && roomName.length >= 3,
    );

    const handleSelectStudent = (newId: string) => {
        setSelectedItemId(newId);
        const found = unscheduledItems.find((item) => item.id === newId);
        if (found?.stage === 'sidang-akhir') {
            setStartTime('08:30');
            setEndTime('09:30');
        } else {
            setStartTime('08:30');
            setEndTime('10:00');
        }
        setRoomOption('');
        setManualRoomName('');
    };

    const handleCreateSchedule = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedItem || !isFormComplete || hasConflict) return;
        const savedStudent = `${selectedItem.studentName} (${selectedItem.stageLabel})`;
        setSubmitting(true);
        router.post(
            '/kaprodi/jadwal',
            {
                item_id: selectedItem.id,
                date_label: dateLabel,
                time_slot: timeSlot,
                room_name: roomName,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedItemId('');
                    setIsoDate('');
                    setDateLabel('');
                    setStartTime('08:30');
                    setEndTime('10:00');
                    setRoomOption('');
                    setManualRoomName('');
                    setScheduledModalInfo(savedStudent);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const applyFilter = (nextStage: string, nextRoom: string) => {
        router.get(
            '/kaprodi/jadwal',
            {
                ...(nextStage !== 'all' ? { stage: nextStage } : {}),
                ...(nextRoom !== 'all' ? { room: nextRoom } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <KaprodiLayout activeMenu="jadwal" kaprodi={kaprodi} canvasClassName="bg-brand-canvas">
            <Head title="Penjadwalan Sidang Paralel" />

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
                        Penjadwalan Sidang Paralel
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Atur jadwal ruang paralel (90 menit Kelayakan · 60 menit Sidang Akhir) dengan deteksi otomatis bentrok ruang maupun bentrok jam menguji dosen, lalu publikasikan ke Angkatan -1.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                <FormErrorBanner errors={errors} />

                {/* Form Penjadwalan Sidang Paralel */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1fa] pb-3.5">
                        <div className="flex items-center gap-2">
                            <CalendarPlus className="h-5 w-5 text-brand-primary" />
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Tetapkan Jadwal Sidang Baru
                            </h2>
                        </div>
                        <span className="rounded-full border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1 text-[11px] font-semibold text-brand-primary">
                            {unscheduledItems.length} Mahasiswa Siap Dijadwalkan
                        </span>
                    </div>

                    {unscheduledItems.length === 0 ? (
                        <p className="mt-4 text-[12px] text-[#6f7a91]">
                            Seluruh mahasiswa yang sudah memiliki Dewan Penguji telah dijadwalkan. Tetapkan penguji baru di menu{' '}
                            <Link href="/kaprodi/plotting" className="font-semibold text-brand-primary underline">
                                Verifikasi &amp; Plotting
                            </Link>
                            .
                        </p>
                    ) : (
                        <form onSubmit={handleCreateSchedule} className="mt-4 space-y-4">
                            <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        1. Pilih Mahasiswa (Sudah Di-Plotting)
                                    </span>
                                    <select
                                        value={selectedItemId}
                                        onChange={(e) => handleSelectStudent(e.target.value)}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    >
                                        <option value="">-- Pilih Mahasiswa --</option>
                                        {unscheduledItems.map((item) => (
                                            <option key={item.id} value={item.id}>
                                                {item.studentName} ({item.nim}) — {item.stageLabel}
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                <div className="block">
                                    <label htmlFor="schedule-date" className="block text-[12px] font-bold text-brand-navy">
                                        2. Hari &amp; Tanggal Pelaksanaan
                                    </label>
                                    <input
                                        id="schedule-date"
                                        type="date"
                                        value={isoDate}
                                        disabled={!selectedItem}
                                        onChange={(e) => {
                                            setIsoDate(e.target.value);
                                            setDateLabel(formatDatePickerToIndonesian(e.target.value));
                                        }}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                    />
                                    {dateLabel && (
                                        <p className="mt-1 text-[11px] font-medium text-brand-primary">
                                            Terformat: {dateLabel}
                                        </p>
                                    )}
                                </div>

                                <div className="block">
                                    <span className="block text-[12px] font-bold text-brand-navy">
                                        3. Rentang Jam Sidang (WIB)
                                    </span>
                                    <div className="mt-1.5 grid grid-cols-2 gap-2">
                                        <input
                                            type="time"
                                            aria-label="Jam mulai sidang"
                                            value={startTime}
                                            disabled={!selectedItem || !dateLabel}
                                            onChange={(e) => setStartTime(e.target.value)}
                                            className="w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                        />
                                        <input
                                            type="time"
                                            aria-label="Jam selesai sidang"
                                            value={endTime}
                                            disabled={!selectedItem || !dateLabel}
                                            onChange={(e) => setEndTime(e.target.value)}
                                            className="w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50"
                                        />
                                    </div>
                                    {startTime && endTime && !isTimeRangeValid && (
                                        <p className="mt-1 text-[11px] font-medium text-rose-600">
                                            Jam selesai harus lebih lambat dari jam mulai.
                                        </p>
                                    )}
                                </div>

                                <div className="block">
                                    <label htmlFor="schedule-room" className="block text-[12px] font-bold text-brand-navy">
                                        4. Ruang / Tempat Sidang
                                    </label>
                                    <select
                                        id="schedule-room"
                                        value={roomOption}
                                        disabled={!dateLabel || !isTimeRangeValid}
                                        onChange={(e) => setRoomOption(e.target.value)}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none disabled:bg-slate-50 disabled:text-[#8b98b1]"
                                    >
                                        <option value="">
                                            {!dateLabel || !isTimeRangeValid
                                                ? '-- Pilih Tanggal & Rentang Jam dahulu --'
                                                : '-- Pilih Ruangan / Tempat --'}
                                        </option>
                                        {rooms.map((room) => {
                                            const occupiedBy = getRoomConflictForSlot(room, timeSlot);
                                            const isRoomDisabled = Boolean(occupiedBy);
                                            return (
                                                <option
                                                    key={room}
                                                    value={room}
                                                    disabled={isRoomDisabled}
                                                >
                                                    {room}
                                                    {occupiedBy
                                                        ? ` — [Tutup · Terpakai: ${occupiedBy.studentName}]`
                                                        : ' (Tersedia)'}
                                                </option>
                                            );
                                        })}
                                        <option value={MANUAL_ROOM_OPTION}>
                                            Lainnya (Input Tempat Manual)
                                        </option>
                                    </select>
                                    {roomOption === MANUAL_ROOM_OPTION && (
                                        <input
                                            type="text"
                                            value={manualRoomName}
                                            onChange={(e) => setManualRoomName(e.target.value)}
                                            placeholder="Masukkan nama ruangan/tempat (mis. Aula Cibiru / Zoom Prodi)"
                                            className="mt-2 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                        />
                                    )}
                                </div>
                            </div>

                            {selectedItem && (
                                <div className="rounded-xl border border-[#e3ecfc] bg-[#f8faff] p-3.5 text-[11px] text-[#415172]">
                                    <span className="font-bold text-brand-navy">Dewan Penguji Terplot: </span>
                                    {selectedItem.examiners.join(' · ')}
                                    <span className="block pt-1 text-[#6f7a91]">
                                        Slot jam atau ruangan yang bentrok otomatis terkunci dan tidak dapat dipilih.
                                    </span>
                                </div>
                            )}

                            {hasConflict && (
                                <div className="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[11px] font-semibold text-rose-700">
                                    <AlertTriangle className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                    <span>
                                        {activeExaminerConflict ??
                                            `Ruang ${roomName} sudah dipakai oleh ${activeRoomConflict?.studentName} pada sesi ini.`}
                                    </span>
                                </div>
                            )}

                            <div className="flex justify-end">
                                <button
                                    type="submit"
                                    disabled={submitting || !isFormComplete || hasConflict}
                                    className="inline-flex min-h-[40px] items-center gap-2 rounded-[10px] bg-brand-primary px-5 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-sidebar disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <CalendarPlus className="h-4 w-4" />
                                    <span>Simpan Jadwal Paralel</span>
                                </button>
                            </div>
                        </form>
                    )}
                </section>

                {/* Filter Bar */}
                <div className="flex flex-col gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff]/70 p-3.5 xl:flex-row xl:items-center xl:justify-between">
                    <div className="flex flex-wrap gap-1.5">
                        {[
                            { key: 'all', label: 'Semua Tahap' },
                            { key: 'sempro', label: 'Sempro' },
                            { key: 'kelayakan', label: 'Sidang Kelayakan' },
                            { key: 'sidang-akhir', label: 'Sidang Akhir' },
                        ].map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => applyFilter(tab.key, roomFilter)}
                                className={`rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition ${
                                    stageFilter === tab.key
                                        ? 'bg-brand-navy text-white'
                                        : 'bg-white text-[#5c6a84] hover:text-brand-navy'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    <select
                        value={roomFilter}
                        onChange={(e) => applyFilter(stageFilter, e.target.value)}
                        aria-label="Filter ruangan"
                        className="rounded-full border border-[#c8daf8] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy focus:border-brand-primary focus:outline-none"
                    >
                        <option value="all">Semua Ruangan</option>
                        {rooms.map((room) => (
                            <option key={room} value={room}>
                                {room}
                            </option>
                        ))}
                    </select>
                </div>

                {/* Daftar Jadwal Paralel */}
                <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                    {schedules.map((item) => (
                        <article
                            key={item.id}
                            className="flex min-w-0 flex-col justify-between rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)]"
                        >
                            <div>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-[10px] font-bold ${
                                                STAGE_BADGE_STYLES[item.stage] ??
                                                'border border-brand-sky-border bg-[#eef3ff] text-brand-primary'
                                            }`}
                                        >
                                            {item.stageLabel} · {item.durationLabel}
                                        </span>
                                        {item.stage === 'sidang-akhir' ? (
                                            <span
                                                className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${
                                                    item.isPublished
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                        : 'border-amber-200 bg-amber-50 text-amber-800'
                                                }`}
                                            >
                                                {item.isPublished ? (
                                                    <CheckCircle2 className="h-3 w-3" />
                                                ) : (
                                                    <Clock className="h-3 w-3" />
                                                )}
                                                <span>
                                                    {item.isPublished
                                                        ? 'Dipublikasikan (Angkatan -1)'
                                                        : 'Draft Prodi'}
                                                </span>
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                <Clock className="h-3 w-3" />
                                                <span>Internal Prodi (Tidak Dipublikasikan)</span>
                                            </span>
                                        )}
                                    </div>
                                    <span className="text-[11px] font-semibold text-[#5c6a84]">
                                        NIM {item.nim}
                                    </span>
                                </div>

                                <h3 className="mt-2.5 font-display text-[17px] font-bold text-brand-navy">
                                    {item.studentName}
                                </h3>
                                <p className="mt-1 text-[12px] leading-relaxed text-[#4f5d78]">
                                    {item.thesisTitle}
                                </p>

                                <div className="mt-3 space-y-1.5 rounded-xl border border-[#e6eefc] bg-[#f8faff] p-3 text-[11px] text-[#354666]">
                                    <p className="flex items-center gap-2 font-bold text-brand-navy">
                                        <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>{item.dateLabel} · {item.timeSlot}</span>
                                    </p>
                                    <p className="flex items-center gap-2">
                                        <MapPin className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>{item.roomName}</span>
                                    </p>
                                    <p className="pt-1">
                                        <span className="font-bold text-brand-navy">Penguji: </span>
                                        {item.examiners.join(', ')}
                                    </p>
                                </div>
                            </div>

                            {item.stage === 'sidang-akhir' && (
                                <div className="mt-4 flex justify-end border-t border-[#edf1fa] pt-3">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                `/kaprodi/jadwal/${item.id}/publikasi`,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                        className={`inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3.5 py-1.5 text-[11px] font-semibold transition ${
                                            item.isPublished
                                                ? 'border border-[#cfdcf4] bg-white text-brand-navy hover:bg-slate-50'
                                                : 'bg-[#2b9b71] text-white hover:bg-emerald-700'
                                        }`}
                                    >
                                        <Globe className="h-3.5 w-3.5" />
                                        <span>
                                            {item.isPublished ? 'Tarik ke Draft' : 'Publikasikan ke Mahasiswa'}
                                        </span>
                                    </button>
                                </div>
                            )}
                        </article>
                    ))}
                </div>
            </div>

            <NextStepModal
                open={scheduledModalInfo !== null}
                onClose={() => setScheduledModalInfo(null)}
                badge="Jadwal Terpublikasi ke Portal"
                title="Jadwal Sidang Tersimpan"
                description={
                    scheduledModalInfo
                        ? `Jadwal untuk ${scheduledModalInfo} telah tersimpan dan muncul pada portal dosen penguji. Staff Kaprodi kini dapat membuat Surat Tugas Penguji agar dapat disahkan di menu SK & Surat Tugas.`
                        : ''
                }
                primaryAction={{ label: 'Buka SK & Surat Tugas', href: '/kaprodi/surat' }}
                secondaryLabel="Atur Jadwal Lainnya"
            />
        </KaprodiLayout>
    );
}
