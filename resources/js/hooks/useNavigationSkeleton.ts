import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * Tampilkan skeleton loading saat navigasi GET antarpindah fitur berlangsung > 150 ms
 * agar perpindahan cepat tidak berkedip (flicker) sementara koneksi lambat tetap responsif.
 */
export function useNavigationSkeleton(delayMs = 150): boolean {
    const [isNavigating, setIsNavigating] = useState(false);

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

    return isNavigating;
}
