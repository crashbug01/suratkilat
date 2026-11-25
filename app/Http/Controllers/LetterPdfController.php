<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LetterType;
use App\Services\Letter\FieldSchemaBuilder;
use App\Services\Letter\LetterRenderer;
use App\Services\Letter\PdfExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * POST /{letterType}/pdf (UC-06).
 *
 * 1) Validasi ulang isian di server dengan aturan yang sama seperti formulir.
 * 2) Render dengan LetterRenderer yang sama seperti pratinjau.
 * 3) Buat PDF di memori, kirim sebagai unduhan, tanpa menyimpan apa pun.
 */
class LetterPdfController extends Controller
{
    public function __invoke(
        Request $request,
        LetterType $letterType,
        FieldSchemaBuilder $schemas,
        LetterRenderer $renderer,
        PdfExporter $exporter,
    ): Response|RedirectResponse {
        $schema = $letterType->field_schema ?? [];

        $validator = Validator::make(
            $request->all(),
            $schemas->rules($schema, 'data'),
            [],
            $schemas->attributes($schema, 'data'),
        );

        if ($validator->fails()) {
            // Kembali ke halaman surat; komponen memulihkan isian dari old('data') dan menampilkan galat.
            return redirect()
                ->route('letter.show', $letterType)
                ->withErrors($validator)
                ->withInput($request->only('data'));
        }

        /** @var array<string, mixed> $data hanya kunci yang ada di skema */
        $data = $validator->validated()['data'] ?? [];

        try {
            $pdf = $exporter->render($renderer->renderFor($letterType, $data), $letterType->title);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('letter.show', $letterType)
                ->withInput(['data' => $data])
                ->with('pdf_error', 'Surat belum dapat dibuat saat ini. Isian Anda masih ada di formulir; silakan coba lagi beberapa saat.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$letterType->slug.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
