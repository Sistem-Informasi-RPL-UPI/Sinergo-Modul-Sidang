import FormErrorBanner from '@/Components/FormErrorBanner';

interface EvaluationErrorBannerProps {
    errors: Record<string, string | undefined>;
}

/** Menampilkan ringkasan error validasi backend di atas tombol simpan penilaian. */
export default function EvaluationErrorBanner({
    errors,
}: EvaluationErrorBannerProps) {
    return (
        <FormErrorBanner
            errors={errors}
            title="Penilaian belum dapat disimpan. Periksa isian berikut:"
        />
    );
}
