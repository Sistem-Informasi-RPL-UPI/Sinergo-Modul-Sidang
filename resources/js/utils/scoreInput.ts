import type { KeyboardEvent } from 'react';

const BLOCKED_KEYS = new Set(['-', '+', 'e', 'E']);

/** Mencegah karakter tanda minus, plus, dan notasi eksponen pada input nilai numerik 0–100. */
export function handleScoreKeyDown(event: KeyboardEvent<HTMLInputElement>): void {
    if (BLOCKED_KEYS.has(event.key)) {
        event.preventDefault();
    }
}

/**
 * Mengizinkan input kosong, angka 0–100, serta desimal dengan koma/titik (maks 2 digit desimal).
 * Mengembalikan null apabila nilai melebihi rentang atau mengandung karakter non-angka.
 */
export function sanitizeScoreInput(rawValue: string): string | null {
    const normalized = rawValue.replace(',', '.').trim();
    if (normalized === '') {
        return '';
    }

    if (!/^(?:\d{1,3})(?:\.\d{0,2})?$/.test(normalized)) {
        return null;
    }

    const numeric = Number(normalized);
    if (!Number.isFinite(numeric) || numeric < 0 || numeric > 100) {
        return null;
    }

    return normalized;
}
