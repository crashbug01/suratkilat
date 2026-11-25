@if (config('site.cookie_banner'))
    @php
        $adsClient = config('site.adsense.client');
        $ga4 = config('site.analytics.ga4');
        $hasOptional = filled($adsClient) || filled($ga4);
    @endphp
    {{--
        Persetujuan cookie (FR-09, UC-09). Disembunyikan sampai JavaScript memastikan belum ada pilihan
        tersimpan; tanpa JavaScript tidak ada skrip pihak ketiga yang dimuat sama sekali.
        Logika ada di resources/js/consent.js.
    --}}
    <div id="cookie-banner" hidden role="region" aria-label="Persetujuan cookie"
         data-adsense-client="{{ $adsClient }}"
         data-ga4="{{ $ga4 }}"
         data-eligibility-url="{{ route('ads.eligibility') }}"
         class="fixed inset-x-0 bottom-0 z-50 border-t border-base-300 bg-base-100 p-4 shadow-lg">
        <div class="mx-auto flex max-w-6xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="max-w-3xl text-sm">
                @if ($hasOptional)
                    Kami memakai cookie esensial agar situs berfungsi. Dengan persetujuan Anda, kami juga memakai cookie
                    iklan dan analitik pihak ketiga. Anda dapat menolak tanpa kehilangan fitur apa pun.
                @else
                    Situs ini hanya memakai cookie esensial agar berfungsi, misalnya untuk keamanan formulir. Tidak ada
                    cookie iklan atau pelacak.
                @endif
                <a href="{{ route('page.privacy') }}" class="link link-primary">Kebijakan Privasi</a>
            </p>
            <div class="flex shrink-0 gap-2">
                @if ($hasOptional)
                    <button type="button" data-consent="reject" class="btn btn-outline min-h-11">Tolak</button>
                    <button type="button" data-consent="accept" class="btn btn-primary min-h-11">Terima</button>
                @else
                    <button type="button" data-consent="reject" class="btn btn-primary min-h-11">Mengerti</button>
                @endif
            </div>
        </div>
    </div>
@endif
