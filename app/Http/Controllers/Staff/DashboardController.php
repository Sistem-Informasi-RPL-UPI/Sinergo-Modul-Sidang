<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\OfficialLetterRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function beranda(Request $request, OfficialLetterRepository $repository): Response
    {
        return Inertia::render('Staff/Beranda', [
            'staff' => $repository->resolveStaffSummary($request->user()),
            'summary' => $repository->getDashboardSummary($request),
        ]);
    }
}
