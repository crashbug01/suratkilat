<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * POST /csp-report: menerima laporan pelanggaran CSP dari browser dan mencatatnya (S6-03).
 *
 * Hanya bidang yang berguna untuk menyusun kebijakan yang dicatat, dengan query string dibuang
 * dari URL dan setiap nilai dipotong. Tidak ada isian surat di laporan CSP; tetap tidak disimpan di luar log.
 * Rute ini dikecualikan dari CSRF (browser mengirimnya tanpa token) dan dibatasi lajunya.
 */
class CspReportController extends Controller
{
    private const MAX_BYTES = 16384;

    private const FIELDS = ['violated-directive', 'effective-directive', 'blocked-uri', 'document-uri', 'source-file', 'disposition', 'line-number'];

    public function __invoke(Request $request): Response
    {
        if ((int) $request->header('Content-Length', '0') > self::MAX_BYTES) {
            return response('', 413);
        }

        $payload = json_decode(substr($request->getContent(), 0, self::MAX_BYTES), true);

        // Format report-uri: {"csp-report": {...}}; Reporting API: [{"type": "csp-violation", "body": {...}}]
        $report = is_array($payload) ? ($payload['csp-report'] ?? $payload[0]['body'] ?? null) : null;

        if (is_array($report)) {
            $clean = [];
            foreach (self::FIELDS as $field) {
                if (isset($report[$field]) && is_scalar($report[$field])) {
                    $clean[$field] = $this->clean($field, (string) $report[$field]);
                }
            }
            Log::warning('csp.violation', $clean);
        }

        return response()->noContent();
    }

    private function clean(string $field, string $value): string
    {
        if (in_array($field, ['blocked-uri', 'document-uri', 'source-file'], true)) {
            $value = (string) strtok($value, '?#');
        }

        return mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? '', 0, 300);
    }
}
