import { Head, router } from '@inertiajs/react';
import { Loader2, ShieldCheck } from 'lucide-react';
import { useEffect, useRef } from 'react';

export default function SsoCallback() {
    const submittedRef = useRef(false);

    useEffect(() => {
        if (submittedRef.current) {
            return;
        }

        submittedRef.current = true;
        router.post('/auth/callback/complete', {}, { replace: true });
    }, []);

    return (
        <>
            <Head title="Memverifikasi SSO — SINERGO" />

            <div
                role="status"
                aria-live="polite"
                className="flex min-h-screen w-full items-center justify-center bg-brand-canvas px-4 text-brand-navy"
            >
                <div className="w-full max-w-sm rounded-[20px] border border-brand-sky bg-white px-7 py-6 text-center shadow-[0_18px_40px_rgba(11,42,76,0.12)]">
                    <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef4ff] text-brand-primary">
                        <ShieldCheck className="h-6 w-6" aria-hidden="true" />
                    </div>

                    <p className="mt-3 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-primary">
                        SINERGO · Prodi RPL UPI
                    </p>

                    <div className="mt-2 flex items-center justify-center gap-2">
                        <Loader2 className="h-4 w-4 animate-spin text-brand-primary" aria-hidden="true" />
                        <h1 className="font-display text-[17px] font-bold text-brand-navy">
                            Memverifikasi Autentikasi SSO...
                        </h1>
                    </div>

                    <p className="mt-1.5 text-[12px] leading-relaxed text-[#5c6a84]">
                        Sedang menyinkronkan sesi akun dan menyiapkan portal Anda.
                    </p>
                </div>
            </div>
        </>
    );
}
