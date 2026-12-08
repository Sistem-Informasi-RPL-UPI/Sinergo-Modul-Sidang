import { AlertCircle } from 'lucide-react';

const TEAM_MEMBERS = [
    {
        name: 'Dwi Raysah Anandifa Kautsar',
        role: 'Full-Stack Developer',
    },
    {
        name: 'Karina Fauzia Setiadi',
        role: 'QA Engineer & PM',
    },
    {
        name: 'Rasya Fadil Arfiano',
        role: 'UI/UX Designer',
    },
] as const;

export default function SidebarCredit() {
    return (
        <div className="group absolute right-3 top-3 z-20">
            <span
                tabIndex={0}
                role="note"
                aria-label="Informasi tim pengembang modul"
                className="inline-flex h-5 w-5 cursor-default items-center justify-center rounded-full text-[#8d9cb8] transition hover:bg-white/80 hover:text-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/30"
            >
                <AlertCircle className="h-3.5 w-3.5" aria-hidden="true" />
            </span>

            <div
                role="tooltip"
                className="pointer-events-none invisible absolute bottom-full right-0 mb-2 w-[224px] translate-y-1 opacity-0 transition-all duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100"
            >
                <div className="relative rounded-[12px] border border-brand-sky-border/90 bg-white px-3 py-2.5 text-left shadow-[0_10px_24px_rgba(20,33,61,0.12)]">
                    <p className="text-[9.5px] font-semibold uppercase tracking-[0.8px] text-[#8e99af]">
                        SINERGO QA TEAM · MODUL SIDANG TA
                    </p>
                    <ul className="mt-2 space-y-1.5">
                        {TEAM_MEMBERS.map((member) => (
                            <li key={member.name} className="leading-tight">
                                <p className="text-[11px] font-semibold text-brand-navy">
                                    {member.name}
                                </p>
                                <p className="text-[10px] font-medium text-[#6f7a91]">
                                    {member.role}
                                </p>
                            </li>
                        ))}
                    </ul>
                    <span
                        aria-hidden="true"
                        className="absolute -bottom-1 right-2 h-2 w-2 rotate-45 border-b border-r border-brand-sky-border/90 bg-white"
                    />
                </div>
            </div>
        </div>
    );
}
