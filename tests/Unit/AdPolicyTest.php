<?php

declare(strict_types=1);

use App\Services\Ads\AdPolicy;

it('mengizinkan iklan untuk Indonesia dan negara di luar wilayah terbatas', function (string $country) {
    expect((new AdPolicy)->isEligibleCountry($country))->toBeTrue();
})->with(['ID', 'id', ' ID ', 'US', 'SG', 'MY', 'AU', 'JP']);

it('menolak iklan untuk EEA, Inggris, dan Swiss', function (string $country) {
    expect((new AdPolicy)->isEligibleCountry($country))->toBeFalse();
})->with(['DE', 'FR', 'NL', 'IE', 'ES', 'IT', 'SE', 'PL', 'NO', 'IS', 'LI', 'GB', 'CH', 'gb', 'ch']);

it('menolak bila negara tidak diketahui atau tidak valid (aman secara bawaan)', function (?string $country) {
    expect((new AdPolicy)->isEligibleCountry($country))->toBeFalse();
})->with([null, '', '  ', 'XX', 'T1', 'IDN', 'I', '12', "ID\nX", 'I D']);

it('mencakup seluruh 27 negara Uni Eropa, 3 negara EEA lain, Inggris, dan Swiss', function () {
    expect(AdPolicy::RESTRICTED)->toHaveCount(32)
        ->and(array_unique(AdPolicy::RESTRICTED))->toHaveCount(32)
        ->and(in_array('ID', AdPolicy::RESTRICTED, true))->toBeFalse();
});
