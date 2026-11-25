{{--
    Slot iklan AdSense di sela konten (PRD 11.3): tidak pernah di dalam formulir, pratinjau, atau PDF.
    Hanya dirender bila ADSENSE_CLIENT dan ADSENSE_SLOT_CONTENT terisi. Tinggi minimal dicadangkan agar
    iklan yang terlambat dimuat tidak menggeser tata letak (CLS); consent.js menyembunyikan slot bila
    pengunjung belum setuju, menolak, atau tidak layak (mis. wilayah yang butuh CMP bersertifikat).
--}}
@if (filled(config('site.adsense.client')) && filled(config('site.adsense.slot_content')))
    <aside aria-label="Iklan" data-ad-container data-ad-slot-id="{{ config('site.adsense.slot_content') }}"
           class="my-10 min-h-[280px] overflow-hidden text-center">
        <p class="mb-1 text-xs uppercase tracking-wide text-base-content/50">Iklan</p>
    </aside>
@endif
