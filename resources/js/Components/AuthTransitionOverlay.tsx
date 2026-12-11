import { Loader2, LogOut, ShieldCheck } from 'lucide-react';

interface AuthTransitionOverlayProps {
    mode: 'login' | 'logout';
}

export default function AuthTransitionOverlay({ mode }: AuthTransitionOverlayProps) {
    const isLogin = mode === 'login';

    return (
        <div
            role="status"
            aria-live="polite"
            className="fixed inset-0 z-[100] flex items-center justify-center bg-brand-canvas/90 px-4 backdrop-blur-sm"
        >
            <div className="w-full max-w-sm rounded-[20px] border border-brand-sky bg-white px-7 py-6 text-center shadow-[0_18px_40px_rgba(11,42,76,0.12)]">
                <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#eef4ff] text-brand-primary">
                    {isLogin ? (
                        <ShieldCheck className="h-6 w-6" aria-hidden="true" />
                    ) : (
                        <LogOut className="h-6 w-6" aria-hidden="true" />
                    )}
                </div>

                <p className="mt-3 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-primary">
                    SINERGO · Prodi RPL UPI
                </p>

                <div className="mt-2 flex items-center justify-center gap-2">
                    <Loader2 className="h-4 w-4 animate-spin text-brand-primary" aria-hidden="true" />
                    <h2 className="font-display text-[17px] font-bold text-brand-navy">
                        {isLogin ? 'Menghubungkan ke SSO...' : 'Mengakhiri Sesi SSO...'}
                    </h2>
                </div>

                <p className="mt-1.5 text-[12px] leading-relaxed text-[#5c6a84]">
                    {isLogin
                        ? 'Sedang mengarahkan Anda ke layanan autentikasi terpadu SINERGO.'
                        : 'Sedang membersihkan sesi lokal dan mengakhiri autentikasi SSO.'}
                </p>
            </div>
        </div>
    );
}
