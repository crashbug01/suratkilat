<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Pembuat data terstruktur JSON-LD (schema.org). Semua keluaran hanya menggambarkan isi yang
 * benar-benar tampil di halaman.
 *
 * Catatan status Google: tampilan khusus (rich result) FAQ dihentikan pada 7 Mei 2026 dan HowTo
 * sejak 2023; BreadcrumbList masih aktif. FAQPage tetap dipasang karena murah dan membantu
 * mesin memahami isi halaman, tetapi jangan mengharapkan perubahan tampilan di hasil pencarian.
 */
final class JsonLd
{
    /**
     * @param  list<array{name: string, url?: string}>  $items  urut dari beranda; item terakhir (halaman ini) boleh tanpa url
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $element = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
            ];
            if (isset($item['url'])) {
                $element['item'] = $item['url'];
            }
            $list[] = $element;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    public function faqPage(array $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ], array_values($faqs)),
        ];
    }

    /** @return array<string, mixed> */
    public function webApplication(string $name, string $url, string $description): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => $name,
            'url' => $url,
            'description' => $description,
            'applicationCategory' => 'UtilitiesApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'id',
            'isAccessibleForFree' => true,
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'IDR',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function webSite(string $name, string $url, string $description): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $name,
            'url' => $url,
            'description' => $description,
            'inLanguage' => 'id',
        ];
    }

    /**
     * Encode aman untuk disisipkan di dalam <script type="application/ld+json">.
     * Karakter < > & ' " di-hex agar teks seperti "</script>" tidak bisa menutup tag.
     *
     * @param  array<string, mixed>  $data
     */
    public static function encode(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }
}
