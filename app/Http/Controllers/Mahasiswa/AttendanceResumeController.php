<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Services\OfficialDocumentGenerator;
use App\Services\UploadStorageService;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceResumeController extends Controller
{
    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'defense_session_id' => ['required', 'integer', 'min:1'],
            'defense_label' => ['nullable', 'string', 'max:255'],
            'resume_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'defense_session_id.required' => 'Sesi sidang RPL yang dipilih wajib valid.',
            'defense_session_id.integer' => 'Sesi sidang RPL yang dipilih wajib valid.',
            'defense_session_id.min' => 'Sesi sidang RPL yang dipilih wajib valid.',
            'resume_file.required' => 'Berkas scan resume wajib diunggah.',
            'resume_file.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            'resume_file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $sessionId = (int) $validated['defense_session_id'];
        $session = DashboardController::findSessionById($sessionId, $request);

        if ($session === null) {
            throw ValidationException::withMessages([
                'defense_session_id' => 'Sesi sidang yang dipilih tidak ditemukan.',
            ]);
        }

        $studentNim = trim((string) ($request->user()?->nim ?? ''));
        if ($studentNim !== '' && trim((string) ($session['nim'] ?? '')) === $studentNim) {
            throw ValidationException::withMessages([
                'defense_session_id' => 'Anda tidak dapat mengirim resume untuk jadwal sidang Anda sendiri.',
            ]);
        }

        $defenseLabel = $session['studentName'].' - '.$session['thesisTitle'];

        $file = $request->file('resume_file');
        $extension = $file->extension() ?: 'pdf';
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = app(UploadStorageService::class)->putFileAs('resumes', $file, $storedName);
        $fileHash = hash_file('sha256', $file->getRealPath());

        $sizeBytes = (int) $file->getSize();
        $sizeLabel = $sizeBytes >= 1048576
            ? number_format($sizeBytes / 1048576, 2).' MB'
            : number_format(max(1, (int) round($sizeBytes / 1024))).' KB';

        $repository->saveAttendanceResume($request, [
            'id' => (string) Str::uuid(),
            'defenseSessionId' => $sessionId,
            'defenseLabel' => $defenseLabel,
            'fileName' => FilenameSanitizer::sanitize($file->getClientOriginalName(), 'resume.pdf'),
            'fileSizeLabel' => $sizeLabel,
            'storedPath' => $storedPath,
            'fileHash' => $fileHash,
            'uploadedAt' => now()->format('d M Y, H:i').' WIB',
            'status' => 'approved',
            'reviewerNote' => null,
        ]);

        return back()->with(
            'success',
            'Berkas scan resume berhasil diunggah dan langsung tercatat sah.'
        );
    }

    public function downloadTemplate(): Response
    {
        $templatePath = resource_path('templates/Template-Resume-Kehadiran-Sidang-RPL.docx');
        if (! is_file($templatePath)) {
            abort(404, 'Template resume kehadiran resmi tidak ditemukan.');
        }

        $binary = file_get_contents($templatePath);
        if ($binary === false) {
            abort(500, 'Gagal membaca berkas template resume.');
        }

        return response($binary, 200, [
            'Content-Type' => OfficialDocumentGenerator::DOCX_MIME,
            'Content-Disposition' => 'attachment; filename="Template-Resume-Kehadiran-Sidang-RPL.docx"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
