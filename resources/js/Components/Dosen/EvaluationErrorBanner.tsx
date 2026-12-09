import { AlertCircle } from 'lucide-react';

interface EvaluationErrorBannerProps {
    errors: Record<string, string | undefined>;
}

/** Menampilkan ringkasan error validasi backend di atas tombol simpan penilaian. */
export default function EvaluationErrorBanner({
    errors,
}: EvaluationErrorBannerProps) {
    const messages = Object.values(errors).filter(
        (message): message is string => Boolean(message),
    );

    if (messages.length === 0) {
        return null;
    }

    return (
        <div
            role="alert"
            className="rounded-[16px] border border-rose-200 bg-rose-50 p-4 text-[12px] text-rose-800"
        >
            <div className="flex items-start gap-2.5">
                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                <div className="min-w-0 flex-1 space-y-1">
                    <p className="font-bold text-rose-900">
                        Penilaian belum dapat disimpan. Periksa isian berikut:
                    </p>
                    <ul className="list-disc space-y-0.5 pl-4 text-rose-700">
                        {messages.map((message, index) => (
                            <li key={`${index}-${message}`}>{message}</li>
                        ))}
                    </ul>
                </div>
            </div>
        </div>
    );
}
