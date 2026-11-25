<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Seo\RobotsTxt;
use Illuminate\Http\Response;

/**
 * GET /robots.txt dinamis: produksi mengizinkan pengindeksan dan menautkan sitemap; lingkungan lain
 * menutup seluruh situs. Hapus public/robots.txt bawaan Laravel agar berkas statis tidak menimpa rute ini.
 */
class RobotsController extends Controller
{
    public function __invoke(RobotsTxt $robots): Response
    {
        return response($robots->build(app()->environment('production'), route('sitemap')), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
