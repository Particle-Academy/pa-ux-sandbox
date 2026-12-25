<?php

declare(strict_types=1);

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Take one-time secrets out of the page addresses stored before 2026-12-25.
 *
 * New rows are cleaned on arrival. This cleans the older ones, once, and keeps
 * what the command reports for /admin/sites: site, field, cleaned form,
 * count and dates, never a stored value. It cannot be undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A new database has nothing to clean and gets no report.
        $stored = collect(['heuristics_events', 'heuristics_sessions', 'heuristics_pixel_pings'])
            ->contains(fn (string $table): bool => Schema::hasTable($table) && DB::table($table)->exists());

        if (! $stored) {
            return;
        }

        $exit = Artisan::call('heuristics:redact-paths', ['--json' => true, '--force' => true]);
        $report = json_decode(trim(Artisan::output()), true);

        if ($exit !== 0 || ! is_array($report) || ! isset($report['total'], $report['report'])) {
            throw new RuntimeException('heuristics:redact-paths did not finish; nothing may be reported as cleaned.');
        }

        Setting::put('heuristics_redaction_report', (string) json_encode(
            ['ranAt' => now()->toIso8601String(), 'total' => $report['total'], 'rows' => $report['report']],
            JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }

    public function down(): void
    {
        // The replaced values are gone on purpose.
    }
};
