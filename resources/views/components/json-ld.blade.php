@props(['data'])
{{-- Data terstruktur. encode() meng-hex karakter < > & agar teks tidak bisa menutup tag script. --}}
<script type="application/ld+json">{!! \App\Services\Seo\JsonLd::encode($data) !!}</script>
