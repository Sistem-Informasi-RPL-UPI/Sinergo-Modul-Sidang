import { Head } from '@inertiajs/react';
import { AlertCircle, ArrowRight, KeyRound, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import AuthTransitionOverlay from '@/Components/AuthTransitionOverlay';

interface SsoErrorPageProps {
    message: string;
    logoutUrl?: string;
}

export default function SsoError({ message }: SsoErrorPageProps) {
    const [isRedirecting, setIsRedirecting] = useState(false);

    return (
        <>
            <Head title="Gagal Autentikasi SSO — SINERGO" />
            {isRedirecting && <AuthTransitionOverlay mode="login" />}

            <div className="min-h-screen w-full overflow-x-clip bg-brand-canvas text-brand-navy">
                <div className="mx-auto flex min-h-screen max-w-xl flex-col justify-center px-4 py-8 sm:px-6">
                    <section className="rounded-[24px] border border-[#dce4f5] bg-white p-6 shadow-sm sm:p-8">
                        <div className="flex items-center gap-3">
                            <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-red-50 text-red-600">
                                <ShieldAlert className="h-6 w-6" />
                            </div>
                            <div>
                                <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-primary">
                                    SINERGO · Prodi RPL UPI
                                </p>
                                <h1 className="text-lg font-bold text-[#14213d] sm:text-xl">
                                    Autentikasi SSO Gagal
                                </h1>
                            </div>
                        </div>

                        <div
                            role="alert"
                            className="mt-5 flex items-start gap-3 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3.5 text-sm leading-relaxed text-red-800"
                        >
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                            <span>{message}</span>
                        </div>

                        <div className="mt-6 flex flex-col gap-3">
                            <a
                                href="/sso/login"
                                onClick={() => setIsRedirecting(true)}
                                className="flex min-h-[48px] w-full items-center justify-center gap-2.5 rounded-[14px] bg-[#14213d] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#1e3159] focus:outline-none focus:ring-2 focus:ring-brand-primary focus:ring-offset-2"
                            >
                                <KeyRound className="h-4 w-4 shrink-0" />
                                <span>{isRedirecting ? 'Mengalihkan ke SSO...' : 'Coba Masuk Lagi via SSO'}</span>
                                <ArrowRight className="h-4 w-4 shrink-0" />
                            </a>
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}
