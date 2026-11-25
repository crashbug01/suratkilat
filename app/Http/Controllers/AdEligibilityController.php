<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ads\AdPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /ads/eligibility: apakah iklan boleh ditayangkan kepada pengunjung ini.
 *
 * Negara dibaca dari header CF-IPCountry (Cloudflare). Endpoint ini sengaja tidak di-cache supaya
 * halaman surat tetap bisa di-cache penuh (hari 6) sementara keputusan iklan dibuat per pengunjung.
 * Tanpa header (bukan di belakang Cloudflare) hasilnya tidak layak: aman secara bawaan.
 */
class AdEligibilityController extends Controller
{
    public function __invoke(Request $request, AdPolicy $policy): JsonResponse
    {
        $eligible = filled(config('site.adsense.client'))
            && $policy->isEligibleCountry($request->header('CF-IPCountry'));

        return response()->json(['eligible' => $eligible])
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'CF-IPCountry');
    }
}
