import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export type SkeletonVariant = 'beranda' | 'form' | 'table' | 'detail' | 'schedule';

export function resolveSkeletonVariant(pathname: string): SkeletonVariant {
    const cleanPath = pathname.replace(/\/+$/, '') || '/';

    if (cleanPath.endsWith('/beranda')) {
        return 'beranda';
    }

    if (/^\/mahasiswa\/(seminar-proposal|sidang-kelayakan|sidang-akhir|yudisium)$/.test(cleanPath)) {
        return 'form';
    }

    if (/^\/dosen\/bimbingan\/[^/]+$/.test(cleanPath) || /^\/dosen\/pengujian\/[^/]+\/[^/]+$/.test(cleanPath)) {
        return 'detail';
    }

    if (/^\/(dosen\/(bimbingan|pengujian)|kaprodi\/(plotting|surat)|mahasiswa\/bimbingan|staff\/surat)/.test(cleanPath)) {
        return 'table';
    }

    if (/^\/(mahasiswa\/jadwal-sidang|kaprodi\/(jadwal|yudisium|mahasiswa)|staff\/arsip)/.test(cleanPath)) {
        return 'schedule';
    }

    return 'table';
}

/**
 * Tampilkan skeleton loading sesuai halaman tujuan saat navigasi GET berlangsung > 150 ms
 * agar perpindahan cepat tidak berkedip (flicker) sementara koneksi lambat tetap responsif.
 */
export function useNavigationSkeleton(delayMs = 150): {
    isNavigating: boolean;
    variant: SkeletonVariant;
} {
    const [isNavigating, setIsNavigating] = useState(false);
    const [variant, setVariant] = useState<SkeletonVariant>('table');

    useEffect(() => {
        let timerId: number | null = null;

        const clearTimer = () => {
            if (timerId !== null) {
                window.clearTimeout(timerId);
                timerId = null;
            }
        };

        const removeStartListener = router.on('start', (event) => {
            const method = event.detail.visit.method.toLowerCase();
            if (method !== 'get') {
                return;
            }

            const targetVariant = resolveSkeletonVariant(event.detail.visit.url.pathname);
            setVariant(targetVariant);

            clearTimer();
            timerId = window.setTimeout(() => {
                setIsNavigating(true);
            }, delayMs);
        });

        const removeFinishListener = router.on('finish', () => {
            clearTimer();
            setIsNavigating(false);
        });

        return () => {
            clearTimer();
            removeStartListener();
            removeFinishListener();
        };
    }, [delayMs]);

    return { isNavigating, variant };
}
