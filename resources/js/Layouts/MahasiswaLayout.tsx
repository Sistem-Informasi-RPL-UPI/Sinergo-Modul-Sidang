import { Link, router, usePage } from '@inertiajs/react';
import { BookOpen, Menu, X } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import AuthTransitionOverlay from '@/Components/AuthTransitionOverlay';
import PageTransitionSkeleton from '@/Components/PageTransitionSkeleton';
import SidebarCredit from '@/Components/SidebarCredit';
import { useNavigationSkeleton } from '@/hooks/useNavigationSkeleton';
import type { SharedPageProps, StageSlug, StudentSummary } from '@/types';

interface MahasiswaLayoutProps {
    activeMenu: 'beranda' | 'pendaftaran' | 'bimbingan' | 'jadwal';
    student: StudentSummary;
    canvasClassName?: string;
    children: ReactNode;
}

const PENDAFTARAN_SUBMENUS: ReadonlyArray<{
    key: StageSlug;
    label: string;
    href: string;
}> = [
    { key: 'sempro', label: 'Seminar Proposal', href: '/mahasiswa/seminar-proposal' },
    { key: 'kelayakan', label: 'Sidang Kelayakan', href: '/mahasiswa/sidang-kelayakan' },
    { key: 'sidang-akhir', label: 'Sidang Akhir', href: '/mahasiswa/sidang-akhir' },
    { key: 'yudisium', label: 'Yudisium', href: '/mahasiswa/yudisium' },
];

export default function MahasiswaLayout({
    activeMenu,
    student,
    canvasClassName = 'bg-brand-canvas',
    children,
}: MahasiswaLayoutProps) {
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [pendaftaranOpen, setPendaftaranOpen] = useState(activeMenu === 'pendaftaran');
    const [isLoggingOut, setIsLoggingOut] = useState(false);
    const { isNavigating, variant } = useNavigationSkeleton();
    const { url, props } = usePage<SharedPageProps>();
    const { stageAccess } = props;
    const currentPath = url.split('?')[0];

    const handleLogout = () => {
        if (isLoggingOut) return;
        setMobileMenuOpen(false);
        setIsLoggingOut(true);
        router.post('/auth/logout', {}, {
            onError: () => setIsLoggingOut(false),
        });
    };

    const sidebarContent = (
        <div className="flex h-full flex-col justify-between">
            <div>
                <div className="flex items-center justify-between px-2 py-2">
                    <Link
                        href="/mahasiswa/beranda"
                        className="flex items-center gap-3 focus:outline-none"
                    >
                        <img
                            src="/images/figma/logo-si-rpl-upi.png"
                            alt="Logo SI RPL UPI"
                            className="h-11 w-11 shrink-0 rounded-[13px] object-cover"
                        />
                        <div className="min-w-0">
                            <p className="font-display text-[20px] font-bold leading-tight text-brand-sidebar">
                                SI RPL UPI
                            </p>
                            <p className="mt-0.5 text-[11px] font-semibold uppercase tracking-[1.2px] text-[#71809b]">
                                PORTAL SIDANG
                            </p>
                        </div>
                    </Link>

                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen(false)}
                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                        aria-label="Tutup menu navigasi"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <nav className="mt-8" aria-label="Menu Utama">
                    <p className="px-3 text-[11px] font-bold uppercase tracking-[1.26px] text-[#9aa5bb]">
                        MENU UTAMA
                    </p>

                    <div className="mt-4 space-y-1.5">
                        <Link
                            href="/mahasiswa/beranda"
                            onClick={() => setMobileMenuOpen(false)}
                            className={`flex min-h-[44px] items-center gap-3 rounded-[12px] px-3.5 py-2.5 text-[13px] font-semibold transition ${
                                activeMenu === 'beranda'
                                    ? 'bg-brand-sidebar text-white shadow-[0_8px_9px_rgba(3,0,183,0.2)]'
                                    : 'text-[#6f7a91] hover:bg-slate-100/80 hover:text-brand-navy'
                            }`}
                        >
                            <img
                                src={
                                    activeMenu === 'beranda'
                                        ? '/images/figma/icons/nav-beranda.svg'
                                        : '/images/figma/icons/nav-beranda-muted.svg'
                                }
                                alt=""
                                className="shrink-0"
                            />
                            <span>Beranda</span>
                        </Link>

                        <div>
                            <button
                                type="button"
                                onClick={() => setPendaftaranOpen((prev) => !prev)}
                                className={`flex min-h-[44px] w-full items-center justify-between rounded-[12px] px-3.5 py-2.5 text-[13px] font-semibold transition ${
                                    activeMenu === 'pendaftaran'
                                        ? 'bg-brand-primary text-white shadow-[0_8px_9px_rgba(3,0,183,0.18)]'
                                        : 'text-[#6f7a91] hover:bg-slate-100/80 hover:text-brand-navy'
                                }`}
                                aria-expanded={pendaftaranOpen}
                            >
                                <span className="flex items-center gap-3">
                                    <img
                                        src="/images/figma/icons/nav-pendaftaran.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                    <span>Pendaftaran Sidang</span>
                                </span>
                                <img
                                    src="/images/figma/icons/chevron-down.svg"
                                    alt=""
                                    className={`shrink-0 transition-transform duration-200 ${
                                        pendaftaranOpen ? 'rotate-180' : ''
                                    }`}
                                />
                            </button>

                            {pendaftaranOpen && (
                                <div className="mt-1 space-y-1 pl-9 pr-2">
                                    {PENDAFTARAN_SUBMENUS.map((item) => {
                                        const isUnlocked = Boolean(stageAccess?.[item.key]);
                                        const isActiveSubmenu = currentPath === item.href;

                                        if (!isUnlocked) {
                                            return (
                                                <div
                                                    key={item.key}
                                                    title="Tahap ini masih terkunci"
                                                    className={`flex min-h-[38px] cursor-not-allowed items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-[12px] ${
                                                        isActiveSubmenu
                                                            ? 'bg-brand-card font-semibold text-brand-primary'
                                                            : 'font-medium text-[#9aa5bb]'
                                                    }`}
                                                >
                                                    <span>{item.label}</span>
                                                    <img
                                                        src="/images/figma/icons/lock.svg"
                                                        alt="Terkunci"
                                                        className="h-3.5 w-auto shrink-0 opacity-70"
                                                    />
                                                </div>
                                            );
                                        }

                                        return (
                                            <Link
                                                key={item.key}
                                                href={item.href}
                                                aria-current={isActiveSubmenu ? 'page' : undefined}
                                                onClick={() => setMobileMenuOpen(false)}
                                                className={`flex min-h-[38px] items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-[12px] transition ${
                                                    isActiveSubmenu
                                                        ? 'bg-brand-card font-semibold text-brand-primary'
                                                        : 'font-medium text-[#6f7a91] hover:bg-brand-card hover:text-brand-primary'
                                                }`}
                                            >
                                                <span>{item.label}</span>
                                            </Link>
                                        );
                                    })}
                                </div>
                            )}
                        </div>

                        {stageAccess?.bimbingan && (
                            <Link
                                href="/mahasiswa/bimbingan"
                                onClick={() => setMobileMenuOpen(false)}
                                className={`flex min-h-[44px] items-center gap-3 rounded-[12px] px-3.5 py-2.5 text-[13px] font-semibold transition ${
                                    activeMenu === 'bimbingan'
                                        ? 'bg-brand-primary text-white shadow-[0_8px_9px_rgba(3,0,183,0.2)]'
                                        : 'text-[#6f7a91] hover:bg-slate-100/80 hover:text-brand-navy'
                                }`}
                            >
                                <BookOpen className="h-[18px] w-[18px] shrink-0" />
                                <span>Bimbingan</span>
                            </Link>
                        )}

                        <Link
                            href="/mahasiswa/jadwal-sidang"
                            onClick={() => setMobileMenuOpen(false)}
                            className={`flex min-h-[44px] items-center gap-3 rounded-[12px] px-3.5 py-2.5 text-[13px] font-semibold transition ${
                                activeMenu === 'jadwal'
                                    ? 'bg-brand-primary text-white shadow-[0_8px_9px_rgba(3,0,183,0.2)]'
                                    : 'text-[#6f7a91] hover:bg-slate-100/80 hover:text-brand-navy'
                            }`}
                        >
                            <img
                                src={
                                    activeMenu === 'jadwal'
                                        ? '/images/figma/icons/nav-jadwal-white.svg'
                                        : '/images/figma/icons/nav-jadwal.svg'
                                }
                                alt=""
                                className="shrink-0"
                            />
                            <span>Jadwal Sidang</span>
                        </Link>
                    </div>
                </nav>
            </div>

            <div className="mt-8 space-y-4">
                <div
                    className="relative rounded-[18px] px-3.5 pb-3.5 pt-5"
                    style={{
                        backgroundImage:
                            'linear-gradient(164deg, rgb(239, 248, 255) 7.7%, rgb(244, 241, 255) 92.3%)',
                    }}
                >
                    <div className="absolute -top-4 left-3.5 flex h-[34px] w-[34px] items-center justify-center rounded-[11px] bg-brand-gold-pill shadow-xs">
                        <img
                            src="/images/figma/icons/sso-sparkle.svg"
                            alt=""
                            className="shrink-0"
                        />
                    </div>
                    <SidebarCredit />
                    <p className="text-[11px] font-bold text-[#14213d]">
                        Terintegrasi SSO
                    </p>
                    <p className="mt-1 text-[10px] leading-[1.45] text-[#71809b]">
                        Data akademik tersinkron otomatis dengan Modul Utama.
                    </p>
                    <div className="mt-2.5 flex items-center gap-1.5">
                        <span className="h-1.5 w-1.5 rounded-full bg-[#2b9b71] shadow-[0_0_0_3px_rgba(43,155,113,0.12)]" />
                        <span className="text-[10px] font-bold text-[#2b9b71]">
                            Tersinkron
                        </span>
                    </div>
                </div>

                <button
                    type="button"
                    onClick={handleLogout}
                    disabled={isLoggingOut}
                    className="flex min-h-[44px] w-full items-center gap-3 rounded-[12px] px-3.5 py-2 text-left text-[12px] font-semibold text-[#939caf] transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-60"
                >
                    <img
                        src="/images/figma/icons/logout.svg"
                        alt=""
                        className="shrink-0"
                    />
                    <span>{isLoggingOut ? 'Keluar...' : 'Keluar'}</span>
                </button>
            </div>
        </div>
    );

    const headerBgClass = canvasClassName === 'bg-white' ? 'bg-white/95' : 'bg-brand-canvas/95';

    return (
        <div className={`min-h-screen w-full overflow-x-clip ${canvasClassName} text-brand-navy`}>
            {isLoggingOut && <AuthTransitionOverlay mode="logout" />}
            {mobileMenuOpen && (
                <div
                    className="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
                    onClick={() => setMobileMenuOpen(false)}
                    aria-hidden="true"
                />
            )}

            <aside
                className={`fixed inset-y-0 left-0 z-50 w-[261px] overflow-y-auto border-r border-white/80 bg-white px-4 pb-5 pt-6 shadow-[0_10px_18px_rgba(32,45,104,0.07)] transition-transform duration-200 lg:rounded-r-[18px] lg:translate-x-0 ${
                    mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
                }`}
            >
                {sidebarContent}
            </aside>

            <div className="flex min-h-screen flex-col pt-[78px] lg:pl-[261px]">
                <header
                    className={`fixed left-0 right-0 top-0 z-30 flex h-[78px] items-center justify-between gap-4 border-b border-slate-200/50 px-4 backdrop-blur-xs sm:px-7 lg:left-[261px] lg:justify-end ${headerBgClass}`}
                >
                    <div className="flex items-center gap-3 lg:hidden">
                        <button
                            type="button"
                            onClick={() => setMobileMenuOpen(true)}
                            className="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#e7ebf6] bg-white text-brand-navy shadow-2xs"
                            aria-label="Buka menu navigasi"
                        >
                            <Menu className="h-5 w-5" />
                        </button>
                        <span className="font-display text-base font-bold text-brand-sidebar">
                            SI RPL UPI
                        </span>
                    </div>

                    <div className="flex items-center gap-2.5 sm:gap-3">
                        <button
                            type="button"
                            className="relative flex h-[38px] w-[38px] items-center justify-center rounded-full border border-[#e7ebf6] bg-white transition hover:bg-slate-50"
                            aria-label="Notifikasi"
                        >
                            <img
                                src="/images/figma/icons/bell.svg"
                                alt=""
                                className="shrink-0"
                            />
                            <span className="absolute right-[8px] top-[7px] h-[7px] w-[7px] rounded-full border border-white bg-[#ff6b6b]" />
                        </button>

                        <div className="hidden h-[30px] w-px bg-[#dfe4f0] sm:block" />

                        <div className="flex items-center gap-2.5 pl-1">
                            <div
                                className="flex h-[39px] w-[39px] shrink-0 items-center justify-center rounded-[13px] text-[11px] font-bold text-white"
                                style={{
                                    backgroundImage:
                                        'linear-gradient(135deg, rgb(3, 0, 183) 0%, rgb(104, 101, 255) 100%)',
                                }}
                            >
                                {student.initials}
                            </div>
                            <div className="hidden min-w-0 sm:block">
                                <p className="truncate text-[12px] font-bold leading-tight text-[#14213d]">
                                    {student.name}
                                </p>
                                <p className="mt-0.5 text-[10px] leading-tight text-[#71809b]">
                                    NIM {student.nim}
                                </p>
                            </div>
                        </div>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-[1120px] flex-1 px-4 pb-12 pt-2 sm:px-7">
                    {isNavigating ? <PageTransitionSkeleton variant={variant} /> : children}
                </main>
            </div>
        </div>
    );
}
