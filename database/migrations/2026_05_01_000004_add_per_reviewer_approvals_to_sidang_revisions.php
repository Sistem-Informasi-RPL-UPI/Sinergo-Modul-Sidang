<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom persetujuan per-reviewer (pembimbing & penguji) secara berurutan pada sidang_revisions.
     */
    public function up(): void
    {
        Schema::table('sidang_revisions', function (Blueprint $table): void {
            if (! Schema::hasColumn('sidang_revisions', 'supervisor_approvals')) {
                $table->json('supervisor_approvals')->nullable()->after('supervisor_verified_at');
            }

            if (! Schema::hasColumn('sidang_revisions', 'examiner_approvals')) {
                $table->json('examiner_approvals')->nullable()->after('examiner_verified_at');
            }
        });
    }

    /**
     * Hapus kolom persetujuan per-reviewer pada sidang_revisions.
     */
    public function down(): void
    {
        Schema::table('sidang_revisions', function (Blueprint $table): void {
            $drops = [];

            if (Schema::hasColumn('sidang_revisions', 'supervisor_approvals')) {
                $drops[] = 'supervisor_approvals';
            }

            if (Schema::hasColumn('sidang_revisions', 'examiner_approvals')) {
                $drops[] = 'examiner_approvals';
            }

            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};
