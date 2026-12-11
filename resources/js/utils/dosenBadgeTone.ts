export function getBoardStatusBadgeClass(statusLabel: string): string {
    const normalized = statusLabel.toLowerCase();

    if (
        normalized.includes('sudah dinilai') ||
        normalized.includes('terkunci') ||
        normalized.includes('selesai') ||
        normalized.includes('disetujui')
    ) {
        return 'border-emerald-200 bg-emerald-50 text-emerald-700';
    }

    if (
        normalized.includes('menunggu') ||
        normalized.includes('belum')
    ) {
        return 'border-amber-200 bg-amber-50 text-amber-800';
    }

    if (
        normalized.includes('sedang') ||
        normalized.includes('ditelaah')
    ) {
        return 'border-sky-200 bg-sky-50 text-sky-800';
    }

    if (
        normalized.includes('pendamping') ||
        normalized.includes('nilai pembimbing')
    ) {
        return 'border-indigo-200 bg-indigo-50 text-indigo-700';
    }

    return 'border-slate-200 bg-slate-50 text-slate-700';
}
