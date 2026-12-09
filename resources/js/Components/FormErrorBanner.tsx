import { AlertCircle } from 'lucide-react';

interface FormErrorBannerProps {
    errors?: Record<string, string | undefined>;
    title?: string;
    className?: string;
}

/** Menampilkan ringkasan seluruh pesan error validasi server-side agar tidak ada kegagalan diam-diam. */
export default function FormErrorBanner({
    errors,
    title = 'Aksi belum dapat diproses. Periksa kembali isian berikut:',
    className = '',
}: FormErrorBannerProps) {
    const messages = Array.from(
        new Set(
            Object.values(errors ?? {}).filter(
                (message): message is string =>
                    typeof message === 'string' && message.trim() !== '',
            ),
        ),
    );

    if (messages.length === 0) {
        return null;
    }

    return (
        <div
            role="alert"
            className={`rounded-[16px] border border-rose-200 bg-rose-50 p-4 text-[12px] text-rose-800 ${className}`.trim()}
        >
            <div className="flex items-start gap-2.5">
                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <div className="min-w-0 flex-1 space-y-1">
                    <p className="font-bold text-rose-900">{title}</p>
                    <ul className="list-disc space-y-0.5 pl-4 text-rose-700">
                        {messages.map((message) => (
                            <li key={message}>{message}</li>
                        ))}
                    </ul>
                </div>
            </div>
        </div>
    );
}
