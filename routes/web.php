<?php

declare(strict_types=1);

use App\Http\Controllers\AdEligibilityController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LetterPdfController;
use App\Http\Controllers\LetterTypeController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\CachePublicPage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->middleware(CachePublicPage::class)->name('home');

Route::get('/kategori/{letterCategory}', CategoryController::class)->middleware(CachePublicPage::class)->name('category.show');

// SEO dan kepatuhan (hari 5). Harus di atas rute slug dinamis.
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/ads/eligibility', AdEligibilityController::class)->middleware('throttle:60,1')->name('ads.eligibility');

// Laporan pelanggaran CSP dari browser (dikecualikan dari CSRF di bootstrap/app.php).
Route::post('/csp-report', CspReportController::class)->middleware('throttle:30,1')->name('csp.report');
// Tanpa rute ini, GET /csp-report jatuh ke rute slug dinamis di bawah dan menghasilkan 404, bukan 405.
Route::match(['get', 'head', 'put', 'patch', 'delete', 'options'], '/csp-report', fn () => abort(405, '', ['Allow' => 'POST']));

// Halaman statis (PRD 11.3). Isinya ada di resources/views/pages.
Route::view('/tentang', 'pages.tentang')->middleware(CachePublicPage::class)->name('page.tentang');
Route::view('/kontak', 'pages.kontak')->middleware(CachePublicPage::class)->name('page.kontak');
Route::view('/kebijakan-privasi', 'pages.kebijakan-privasi')->middleware(CachePublicPage::class)->name('page.privacy');
Route::view('/syarat-penggunaan', 'pages.syarat-penggunaan')->middleware(CachePublicPage::class)->name('page.terms');

// Unduh PDF (UC-06): dibatasi laju per IP (lihat RateLimiter 'letter-pdf' di AppServiceProvider).
Route::post('/{letterType}/pdf', LetterPdfController::class)
    ->where('letterType', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:letter-pdf')
    ->name('letter.pdf');

// Rute slug dinamis HARUS paling akhir, agar tidak menimpa rute di atasnya.
// Binding 'letterType' didefinisikan di AppServiceProvider (hanya surat terbit).
Route::get('/{letterType}', LetterTypeController::class)
    ->where('letterType', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('letter.show');
