<?php

use App\Http\Controllers\Auth\SsoAuthController;
use App\Http\Controllers\Dosen\BimbinganController as DosenBimbinganController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Dosen\OfficialLetterController as DosenOfficialLetterController;
use App\Http\Controllers\Dosen\SeminarProposalController as DosenSeminarProposalController;
use App\Http\Controllers\Dosen\SidangAkhirController as DosenSidangAkhirController;
use App\Http\Controllers\Dosen\SidangKelayakanController as DosenSidangKelayakanController;
use App\Http\Controllers\Kaprodi\DashboardController as KaprodiDashboardController;
use App\Http\Controllers\Kaprodi\OfficialLetterController as KaprodiOfficialLetterController;
use App\Http\Controllers\Kaprodi\PlottingController as KaprodiPlottingController;
use App\Http\Controllers\Kaprodi\ScheduleController as KaprodiScheduleController;
use App\Http\Controllers\Kaprodi\StudentManagementController as KaprodiStudentManagementController;
use App\Http\Controllers\Kaprodi\YudisiumController as KaprodiYudisiumController;
use App\Http\Controllers\Staff\ArchiveController as StaffArchiveController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\OfficialLetterController as StaffOfficialLetterController;
use App\Http\Controllers\Mahasiswa\AttendanceResumeController;
use App\Http\Controllers\Mahasiswa\BimbinganController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\Mahasiswa\LegacyArchiveController;
use App\Http\Controllers\Mahasiswa\SeminarProposalController;
use App\Http\Controllers\Mahasiswa\SidangAkhirController;
use App\Http\Controllers\Mahasiswa\SidangKelayakanController;
use App\Http\Controllers\Mahasiswa\YudisiumController;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return redirect()->to(SsoService::homeRouteForRole($request->user()->role));
    }

    return redirect()->route('login');
})->name('home');

Route::get('/login', [SsoAuthController::class, 'redirectToSso'])
    ->middleware('throttle:sso-auth')
    ->name('login');

Route::get('/sso/login', [SsoAuthController::class, 'redirectToSso'])
    ->middleware('throttle:sso-auth')
    ->name('sso.launch');

Route::prefix('auth')->name('sso.')->middleware('throttle:sso-auth')->group(function (): void {
    Route::get('/login', [SsoAuthController::class, 'redirectToSso'])
        ->name('login');

    Route::get('/callback', [SsoAuthController::class, 'callback'])
        ->name('callback');

    Route::post('/callback/complete', [SsoAuthController::class, 'completeCallback'])
        ->name('callback.complete');

    Route::post('/logout', [SsoAuthController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');
});

Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['auth', 'portal.role:mahasiswa'])
    ->group(function (): void {
    Route::get('/beranda', [DashboardController::class, 'beranda'])
        ->name('beranda.alias');

    Route::get('/jadwal-sidang', [DashboardController::class, 'jadwalSidang'])
        ->name('jadwal-sidang');

    Route::get('/bimbingan', [BimbinganController::class, 'index'])
        ->name('bimbingan.index');

    Route::post('/bimbingan', [BimbinganController::class, 'store'])
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.store');

    Route::get('/bimbingan/kartu-bimbingan', [BimbinganController::class, 'downloadCard'])
        ->name('bimbingan.card');

    Route::post('/resume-kehadiran', [AttendanceResumeController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('resume.store');

    Route::get('/resume-kehadiran/template', [AttendanceResumeController::class, 'downloadTemplate'])
        ->name('resume.template');

    Route::get('/seminar-proposal', [SeminarProposalController::class, 'index'])
        ->name('sempro.index');

    Route::post('/seminar-proposal', [SeminarProposalController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('sempro.store');

    Route::post('/seminar-proposal/perbaikan', [SeminarProposalController::class, 'storeRevision'])
        ->middleware('throttle:file-uploads')
        ->name('sempro.revision.store');

    Route::get('/seminar-proposal/dokumen/{type}', [SeminarProposalController::class, 'downloadDocument'])
        ->name('sempro.download');

    Route::get('/sidang-kelayakan', [SidangKelayakanController::class, 'index'])
        ->name('kelayakan.index');

    Route::post('/sidang-kelayakan', [SidangKelayakanController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('kelayakan.store');

    Route::post('/sidang-kelayakan/perbaikan', [SidangKelayakanController::class, 'storeRevision'])
        ->middleware('throttle:file-uploads')
        ->name('kelayakan.revision.store');

    Route::get('/sidang-kelayakan/dokumen/{type}', [SidangKelayakanController::class, 'downloadDocument'])
        ->name('kelayakan.document');

    Route::get('/sidang-akhir', [SidangAkhirController::class, 'index'])
        ->name('sidang-akhir.index');

    Route::post('/sidang-akhir', [SidangAkhirController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('sidang-akhir.store');

    Route::post('/sidang-akhir/perbaikan', [SidangAkhirController::class, 'storeRevision'])
        ->middleware('throttle:file-uploads')
        ->name('sidang-akhir.revision.store');

    Route::post('/sidang-akhir/ajukan-konfirmasi', [SidangAkhirController::class, 'submitRevisionConfirmation'])
        ->middleware('throttle:portal-mutations')
        ->name('sidang-akhir.confirm-revision');

    Route::get('/sidang-akhir/dokumen/{type}', [SidangAkhirController::class, 'downloadDocument'])
        ->name('sidang-akhir.document');

    Route::get('/yudisium', [YudisiumController::class, 'index'])
        ->name('yudisium.index');

    Route::post('/yudisium', [YudisiumController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('yudisium.store');

    Route::get('/yudisium/dokumen/{type}', [YudisiumController::class, 'downloadDocument'])
        ->name('yudisium.document');

    Route::post('/arsip-migrasi/{stage}', [LegacyArchiveController::class, 'store'])
        ->middleware('throttle:file-uploads')
        ->name('legacy-archive.store');

    Route::get('/arsip-migrasi/{stage}/unduh', [LegacyArchiveController::class, 'download'])
        ->name('legacy-archive.download');
});

Route::redirect('/dosen', '/dosen/beranda');

Route::prefix('dosen')
    ->name('dosen.')
    ->middleware(['auth', 'portal.role:dosen,kaprodi'])
    ->where(['nim' => '[A-Za-z0-9._-]{3,32}'])
    ->group(function (): void {
    Route::get('/beranda', [DosenDashboardController::class, 'beranda'])
        ->name('beranda');

    Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])
        ->name('bimbingan.index');

    Route::get('/bimbingan/{nim}', [DosenBimbinganController::class, 'show'])
        ->name('bimbingan.show');

    Route::post('/bimbingan/{nim}/sesi/{sessionNumber}', [DosenBimbinganController::class, 'reviewSession'])
        ->whereNumber('sessionNumber')
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.session.review');

    Route::post('/bimbingan/{nim}/sesi-sahkan-semua', [DosenBimbinganController::class, 'approveAllSessions'])
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.sessions.approve-all');

    Route::post('/bimbingan/{nim}/nilai-d04', [DosenBimbinganController::class, 'storeEvaluation'])
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.d04.store');

    Route::get('/bimbingan/{nim}/kartu-bimbingan', [DosenBimbinganController::class, 'downloadCard'])
        ->name('bimbingan.card.download');

    Route::post('/bimbingan/{nim}/revisi-kelayakan', [DosenBimbinganController::class, 'reviewKelayakanRevision'])
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.kelayakan.review');

    Route::get('/bimbingan/{nim}/revisi-kelayakan/unduh', [DosenBimbinganController::class, 'downloadKelayakanRevision'])
        ->name('bimbingan.kelayakan.download');

    Route::post('/bimbingan/{nim}/revisi/{stage}', [DosenBimbinganController::class, 'reviewStageRevision'])
        ->where(['stage' => 'kelayakan|sidang-akhir'])
        ->middleware('throttle:portal-mutations')
        ->name('bimbingan.revision.review');

    Route::get('/bimbingan/{nim}/revisi/{stage}/unduh', [DosenBimbinganController::class, 'downloadStageRevision'])
        ->where(['stage' => 'kelayakan|sidang-akhir'])
        ->name('bimbingan.revision.download');

    Route::get('/bimbingan/{nim}/form-catatan/{stage}', [DosenBimbinganController::class, 'downloadRevisionForm'])
        ->where(['stage' => 'kelayakan|sidang-akhir'])
        ->name('bimbingan.revision-form.download');

    Route::get('/pengujian/seminar-proposal', [DosenSeminarProposalController::class, 'index'])
        ->name('pengujian.sempro.index');

    Route::get('/pengujian/seminar-proposal/{nim}', [DosenSeminarProposalController::class, 'show'])
        ->name('pengujian.sempro.show');

    Route::post('/pengujian/seminar-proposal/{nim}/nilai', [DosenSeminarProposalController::class, 'storeEvaluation'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.sempro.store');

    Route::post('/pengujian/seminar-proposal/{nim}/verifikasi-revisi', [DosenSeminarProposalController::class, 'verifyRevision'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.sempro.revision.verify');

    Route::get('/pengujian/seminar-proposal/{nim}/dokumen/{type}', [DosenSeminarProposalController::class, 'downloadDocument'])
        ->name('pengujian.sempro.download');

    Route::get('/pengujian/sidang-kelayakan', [DosenSidangKelayakanController::class, 'index'])
        ->name('pengujian.kelayakan.index');

    Route::get('/pengujian/sidang-kelayakan/{nim}', [DosenSidangKelayakanController::class, 'show'])
        ->name('pengujian.kelayakan.show');

    Route::post('/pengujian/sidang-kelayakan/{nim}/nilai', [DosenSidangKelayakanController::class, 'storeEvaluation'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.kelayakan.store');

    Route::post('/pengujian/sidang-kelayakan/{nim}/verifikasi-revisi', [DosenSidangKelayakanController::class, 'verifyRevision'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.kelayakan.revision.verify');

    Route::get('/pengujian/sidang-kelayakan/{nim}/dokumen/{type}', [DosenSidangKelayakanController::class, 'downloadDocument'])
        ->name('pengujian.kelayakan.download');

    Route::get('/pengujian/sidang-akhir', [DosenSidangAkhirController::class, 'index'])
        ->name('pengujian.akhir.index');

    Route::get('/pengujian/sidang-akhir/{nim}', [DosenSidangAkhirController::class, 'show'])
        ->name('pengujian.akhir.show');

    Route::post('/pengujian/sidang-akhir/{nim}/nilai', [DosenSidangAkhirController::class, 'storeEvaluation'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.akhir.store');

    Route::post('/pengujian/sidang-akhir/{nim}/verifikasi-revisi', [DosenSidangAkhirController::class, 'verifyRevision'])
        ->middleware('throttle:portal-mutations')
        ->name('pengujian.akhir.revision.verify');

    Route::get('/pengujian/sidang-akhir/{nim}/dokumen/{type}', [DosenSidangAkhirController::class, 'downloadDocument'])
        ->name('pengujian.akhir.download');

    Route::get('/surat/{letterId}/unduh', [DosenOfficialLetterController::class, 'serve'])
        ->where(['letterId' => '[A-Za-z0-9_-]{1,32}'])
        ->name('surat.serve');
});

Route::redirect('/kaprodi', '/kaprodi/beranda');

Route::prefix('kaprodi')
    ->name('kaprodi.')
    ->middleware(['auth', 'portal.role:kaprodi'])
    ->where(['nim' => '[A-Za-z0-9._-]{3,32}'])
    ->group(function (): void {
    Route::get('/beranda', [KaprodiDashboardController::class, 'beranda'])
        ->name('beranda');

    Route::get('/plotting', [KaprodiPlottingController::class, 'index'])
        ->name('plotting.index');

    Route::post('/plotting/{stage}/{nim}/verifikasi', [KaprodiPlottingController::class, 'verify'])
        ->middleware('throttle:portal-mutations')
        ->name('plotting.verify');

    Route::get('/plotting/{stage}/{nim}/dokumen/{docKey}', [KaprodiPlottingController::class, 'document'])
        ->where(['stage' => 'sempro|kelayakan|sidang-akhir', 'docKey' => '[A-Za-z0-9_-]{2,64}'])
        ->name('plotting.document');

    Route::post('/plotting/{stage}/{nim}/penguji', [KaprodiPlottingController::class, 'assignBoard'])
        ->middleware('throttle:portal-mutations')
        ->name('plotting.assign');

    Route::post('/plotting/sempro/{nim}/pembimbing', [KaprodiPlottingController::class, 'assignSupervisors'])
        ->middleware('throttle:portal-mutations')
        ->name('plotting.supervisors');

    Route::get('/jadwal', [KaprodiScheduleController::class, 'index'])
        ->name('jadwal.index');

    Route::post('/jadwal', [KaprodiScheduleController::class, 'store'])
        ->middleware('throttle:portal-mutations')
        ->name('jadwal.store');

    Route::post('/jadwal/{id}/publikasi', [KaprodiScheduleController::class, 'togglePublish'])
        ->middleware('throttle:portal-mutations')
        ->name('jadwal.publish');

    Route::get('/yudisium', [KaprodiYudisiumController::class, 'index'])
        ->name('yudisium.index');

    Route::post('/yudisium/{nim}/jadwalkan', [KaprodiYudisiumController::class, 'schedule'])
        ->middleware('throttle:portal-mutations')
        ->name('yudisium.schedule');

    Route::post('/yudisium/{nim}/sahkan', [KaprodiYudisiumController::class, 'approve'])
        ->middleware('throttle:portal-mutations')
        ->name('yudisium.approve');

    Route::get('/yudisium/{nim}/dokumen/{docKey}', [KaprodiYudisiumController::class, 'document'])
        ->where(['docKey' => '[A-Za-z0-9_-]{2,64}'])
        ->name('yudisium.document');

    Route::get('/yudisium/{nim}/skl', [KaprodiYudisiumController::class, 'downloadSk'])
        ->name('yudisium.skl');

    Route::get('/mahasiswa', [KaprodiStudentManagementController::class, 'index'])
        ->name('mahasiswa.index');

    Route::post('/mahasiswa/{nim}/penempatan', [KaprodiStudentManagementController::class, 'updatePlacement'])
        ->middleware('throttle:portal-mutations')
        ->name('mahasiswa.placement');

    Route::get('/mahasiswa/{nim}/arsip/{stage}', [KaprodiStudentManagementController::class, 'downloadArchive'])
        ->name('mahasiswa.archive.download');

    Route::get('/surat', [KaprodiOfficialLetterController::class, 'index'])
        ->name('surat.index');

    Route::post('/surat/{letterId}/sahkan', [KaprodiOfficialLetterController::class, 'publish'])
        ->where(['letterId' => '[A-Za-z0-9_-]{1,32}'])
        ->middleware('throttle:portal-mutations')
        ->name('surat.publish');

    Route::get('/surat/{letterId}/draft', [KaprodiOfficialLetterController::class, 'downloadDraft'])
        ->where(['letterId' => '[A-Za-z0-9_-]{1,32}'])
        ->name('surat.draft');

    Route::get('/surat/{letterId}/scan', [KaprodiOfficialLetterController::class, 'serveScan'])
        ->where(['letterId' => '[A-Za-z0-9_-]{1,32}'])
        ->name('surat.scan');
});

Route::redirect('/staff', '/staff/beranda');

Route::prefix('staff')
    ->name('staff.')
    ->middleware(['auth', 'portal.role:staff_kaprodi,kaprodi'])
    ->where(['nim' => '[A-Za-z0-9._-]{3,32}', 'letterId' => '[A-Za-z0-9_-]{1,32}'])
    ->group(function (): void {
    Route::get('/beranda', [StaffDashboardController::class, 'beranda'])
        ->name('beranda');

    Route::get('/surat', [StaffOfficialLetterController::class, 'index'])
        ->name('surat.index');

    Route::post('/surat', [StaffOfficialLetterController::class, 'store'])
        ->middleware('throttle:portal-mutations')
        ->name('surat.store');

    Route::get('/surat/{letterId}/draft', [StaffOfficialLetterController::class, 'downloadDraft'])
        ->name('surat.draft');

    Route::post('/surat/{letterId}/unggah-scan', [StaffOfficialLetterController::class, 'uploadScan'])
        ->middleware('throttle:file-uploads')
        ->name('surat.upload');

    Route::get('/surat/{letterId}/scan', [StaffOfficialLetterController::class, 'serveScan'])
        ->name('surat.scan');

    Route::get('/arsip', [StaffArchiveController::class, 'index'])
        ->name('arsip.index');

    Route::get('/arsip/{nim}/dokumen/{docType}', [StaffArchiveController::class, 'downloadDocument'])
        ->where(['docType' => 'kartu-bimbingan|form-revisi-kelayakan|form-revisi-sidang-akhir'])
        ->name('arsip.document');
});
