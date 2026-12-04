@php
    $isAirport = str_contains($area->name, 'Airport');
    $pageHeading = $isAirport
        ? __('Taxi to :area', ['area' => $area->name])
        : __('Taxi Service in :area', ['area' => $area->name]);
    $pageTitle = $area->meta_title ?: ($isAirport
        ? __('Taxi from Bilzen to :area', ['area' => $area->name])
        : __('Taxi :area: reserve your ride', ['area' => $area->name]));
    // Visible intro: the admin-written area description. The meta
    // description is kept separate and within ~155 characters so search
    // results don't cut it off mid-sentence.
    $introText = $area->description
        ? __($area->description)
        : __('Reliable taxi service in :area — airport transfers, city rides, and fixed, upfront pricing.', ['area' => $area->name]);
    $metaDescription = $area->meta_description
        ?: (mb_strlen(strip_tags($introText)) <= 158
            ? strip_tags($introText)
            : preg_replace('/\s+\S*$/u', '', mb_substr(strip_tags($introText), 0, 155)).'…');
    // The two airports with a dedicated Bilzen landing page get a
    // contextual link to it.
    $dedicatedAirportPage = in_array($area->slug, ['maastricht-aachen-airport', 'brussels-zaventem-airport'], true)
        && isset(\App\Models\Page::PAGES['taxi-maastricht-brussels-airport'])
        && \App\Models\Page::where('slug', 'taxi-maastricht-brussels-airport')->where('is_active', true)->exists();
    // Conversion helpers: WhatsApp link, fixed-price routes that touch this
    // area, and an area-specific FAQ (towns only, not airports).
    $bookingSettings = booking_setting();
    $bookingWidgetOn = (bool) ($bookingSettings->website_booking_enabled && $bookingSettings->guest_booking_enabled);
    $bookHref = $bookingWidgetOn ? '#booking-widget' : route('pages.home').'#booking-widget';
    $waDigits = setting('whatsapp') ? preg_replace('/\D+/', '', setting('whatsapp')) : null;
    $phoneDisplay = setting('phone') ?: setting('whatsapp');
    $areaRoutes = $isAirport ? collect() : \App\Models\PopularRoute::active()
        ->where(fn ($q) => $q->where('pickup', 'like', '%'.$area->name.'%')->orWhere('dropoff', 'like', '%'.$area->name.'%'))
        ->latest()
        ->limit(6)
        ->get();
    $areaFaq = $isAirport ? [] : array_values(array_filter([
        [
            'question' => __('How do I book a taxi in :area?', ['area' => $area->name]),
            'answer' => $phoneDisplay
                ? __('Fill in the booking form on this page for an instant price estimate, or call or WhatsApp us at :phone. We confirm your ride as soon as possible.', ['phone' => $phoneDisplay])
                : __('Fill in the booking form on this page for an instant price estimate. We confirm your ride as soon as possible.'),
        ],
        [
            'question' => __('What does a taxi in :area cost?', ['area' => $area->name]),
            'answer' => __('You pay a fixed price agreed in advance, without a taximeter. Enter your trip in the booking form above to see your price straight away.'),
        ],
        [
            'question' => __('Can I book a taxi in :area early in the morning or late at night?', ['area' => $area->name]),
            'answer' => __('Yes. We also drive early in the morning and late at night, for example for airport transfers. Book ahead so we can plan your pickup.'),
        ],
        [
            'question' => __('Do you drive from :area to the airport?', ['area' => $area->name]),
            'answer' => __('Yes. We drive from :area to Maastricht Aachen Airport, Brussels Airport and other airports at a fixed price. Add your flight number when you book.', ['area' => $area->name]),
        ],
        [
            'question' => __('How many passengers and suitcases fit in the taxi?'),
            'answer' => __('Our Toyota C-HR seats up to 4 passengers with 2 pieces of luggage.'),
        ],
    ]));
    $breadcrumbItems = [
        ['label' => __('Home'), 'url' => route('pages.home')],
        ['label' => __('Areas'), 'url' => route('pages.show', 'areas')],
        ['label' => $area->name, 'url' => null],
    ];
@endphp

<x-layouts.public
    :title="$pageTitle"
    :description="$metaDescription"
    current-slug="areas"
    :og-image="$area->og_image_url"
    :canonical-override="$area->canonical_override"
    :robots-index="$area->robots_index"
    :robots-follow="$area->robots_follow"
>
    <x-breadcrumbs :items="$breadcrumbItems" />

    {{-- Header --}}
    <section class="border-b border-luxury-border bg-gradient-to-br from-luxury-charcoal to-luxury-graphite">
        <div class="mx-auto max-w-5xl px-4 py-16 text-center sm:px-6 sm:py-20 lg:px-8">
            <a href="{{ route('pages.show', 'areas') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-luxury-muted transition hover:text-luxury-gold">
                <x-icon name="chevron-left" class="h-3.5 w-3.5 rtl:rotate-180" />
                {{ __('All Areas') }}
            </a>

            <div class="mt-4 flex items-center justify-center gap-2 text-luxury-gold">
                <x-icon name="map-pin" class="h-5 w-5" />
                <span class="text-sm font-semibold uppercase tracking-wide">{{ __('Service Area') }}</span>
            </div>

            <h1 class="animate-fade-up mt-3 text-3xl font-semibold leading-tight tracking-tight text-luxury-white sm:text-5xl">
                {{ $pageHeading }}
            </h1>

            <p class="animate-fade-up delay-1 mx-auto mt-5 max-w-2xl text-base text-luxury-muted">
                {{ $introText }}
            </p>

            @if ($dedicatedAirportPage)
                <p class="mx-auto mt-3 max-w-2xl text-sm text-luxury-muted">
                    {{ __('Planning your trip?') }}
                    <a href="{{ route('pages.show', 'taxi-maastricht-brussels-airport') }}" class="font-semibold text-luxury-gold underline hover:text-luxury-gold-light">{{ __('Read how a taxi from Bilzen to Maastricht Aachen Airport or Brussels Airport works') }}</a>.
                </p>
            @endif

            <div class="animate-fade-up delay-2 mt-8 flex flex-row items-center justify-center gap-3">
                <a href="{{ $bookHref }}"
                    class="inline-flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-luxury-gold px-4 py-3 text-xs font-semibold text-luxury-black transition hover:bg-luxury-gold-light active:scale-[0.98] sm:flex-none sm:gap-2 sm:px-7 sm:py-3.5 sm:text-sm">
                    <x-icon name="calendar" class="h-4 w-4 shrink-0" />
                    {{ __('Book Now') }}
                </a>
                @if (setting('phone'))
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('phone')) }}"
                        class="inline-flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-luxury-white/30 bg-white/5 px-4 py-3 text-xs font-semibold text-luxury-white backdrop-blur transition hover:border-luxury-white/60 hover:bg-white/10 sm:flex-none sm:gap-2 sm:px-7 sm:py-3.5 sm:text-sm">
                        <x-icon name="phone" class="h-4 w-4 shrink-0" />
                        {{ __('Call Now') }}
                    </a>
                @endif
                @if ($waDigits)
                    <a href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode(__('Hi! I would like to book a taxi in :area.', ['area' => $area->name])) }}" target="_blank" rel="noopener"
                        class="inline-flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-[#25D366]/60 bg-[#25D366]/10 px-4 py-3 text-xs font-semibold text-luxury-white transition hover:bg-[#25D366]/20 sm:flex-none sm:gap-2 sm:px-7 sm:py-3.5 sm:text-sm">
                        <x-whatsapp-icon class="h-4 w-4 shrink-0" />
                        {{ __('WhatsApp') }}
                    </a>
                @endif
            </div>

            <ul class="mx-auto mt-8 flex max-w-3xl flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-luxury-muted sm:text-sm">
                <li class="flex items-center gap-1.5"><x-icon name="check-circle" class="h-4 w-4 text-luxury-gold" />{{ __('Fixed price, no taximeter') }}</li>
                <li class="flex items-center gap-1.5"><x-icon name="check-circle" class="h-4 w-4 text-luxury-gold" />{{ __('Pickup at your door') }}</li>
                <li class="flex items-center gap-1.5"><x-icon name="check-circle" class="h-4 w-4 text-luxury-gold" />{{ __('Book by phone, WhatsApp or online') }}</li>
            </ul>
        </div>
    </section>

    {{-- Booking form right on the landing page (ads land here) --}}
    @if ($bookingWidgetOn)
    <section class="border-b border-luxury-border">
        <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="mx-auto mb-8 max-w-2xl text-center">
                <h2 class="text-2xl font-semibold text-luxury-white sm:text-3xl">
                    {{ $isAirport ? __('Book your transfer to :area', ['area' => $area->name]) : __('Book your taxi in :area', ['area' => $area->name]) }}
                </h2>
                <p class="mt-3 text-luxury-muted">{{ __('Enter your trip for an instant price estimate. Fixed price, no taximeter.') }}</p>
            </div>
            <x-booking-search-box />
        </div>
    </section>
    @endif

    {{-- Fixed-price routes from/to this area --}}
    @if ($areaRoutes->isNotEmpty())
        <section class="border-b border-luxury-border">
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <h2 class="text-2xl font-semibold text-luxury-white sm:text-3xl">{{ __('Fixed prices from and to :area', ['area' => $area->name]) }}</h2>
                    <p class="mt-3 text-luxury-muted">{{ __('Book directly via WhatsApp at a fixed price.') }}</p>
                </div>
                <div class="mt-10 grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($areaRoutes as $route)
                        <x-route-card :route="$route" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Fleet — same live fleet showcase (filters, search, slider) used on the homepage --}}
    @include('pages.sections.fleet', ['section' => new \App\Models\PageSection([
        'type' => 'fleet',
        'heading' => __('Our Vehicle'),
        'subheading' => $isAirport
            ? __('The vehicle we\'ll send for your :area transfer.', ['area' => $area->name])
            : __('The vehicle we\'ll send for your ride in :area.', ['area' => $area->name]),
        'content' => ['limit' => 12],
    ])])

    {{-- Customer reviews --}}
    @include('pages.sections.testimonials', ['section' => new \App\Models\PageSection([
        'type' => 'testimonials',
        'heading' => __('What our customers say'),
        'content' => ['limit' => 6, 'min_rating' => 4],
    ])])

    {{-- Area FAQ (also outputs FAQPage schema) --}}
    @if (! empty($areaFaq))
        @include('pages.sections.faq', ['section' => new \App\Models\PageSection([
            'type' => 'faq',
            'heading' => __('Frequently asked questions about a taxi in :area', ['area' => $area->name]),
            'content' => $areaFaq,
        ])])
    @endif

    {{-- Nearby areas --}}
    @if ($nearbyAreas->isNotEmpty())
        <section class="border-b border-luxury-border">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                <h2 class="text-center text-lg font-semibold text-luxury-white">{{ __('Also Serving Nearby') }}</h2>

                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    @foreach ($nearbyAreas as $nearby)
                        <a href="{{ route('areas.show', $nearby) }}"
                            class="flex items-center gap-2 rounded-xl border border-luxury-border bg-luxury-charcoal px-4 py-3 transition hover:border-luxury-gold/40">
                            <x-icon name="map-pin" class="h-4 w-4 shrink-0 text-luxury-gold" />
                            <span class="text-sm font-medium text-luxury-white">{{ $nearby->name }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="mt-6 text-center">
                    <a href="{{ route('pages.show', 'areas') }}" class="text-sm font-semibold text-luxury-gold hover:text-luxury-gold-light">
                        {{ __('View All Areas') }}
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- CTA --}}
    <section class="border-b border-luxury-border">
        <div class="mx-auto max-w-3xl px-4 py-16 text-center sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-luxury-white sm:text-3xl">{{ __('Ready to Book?') }}</h2>
            <p class="mt-3 text-luxury-muted">
                {{ $isAirport ? __('Reserve your fixed-price transfer to :area in minutes.', ['area' => $area->name]) : __('Reserve your taxi in :area in minutes.', ['area' => $area->name]) }}
            </p>
            <a href="{{ $bookHref }}"
                class="mt-6 inline-flex items-center justify-center gap-2 rounded-lg bg-luxury-gold px-7 py-3.5 text-sm font-semibold text-luxury-black transition hover:bg-luxury-gold-light active:scale-[0.98]">
                <x-icon name="calendar" class="h-4 w-4" />
                {{ __('Book Now') }}
            </a>
        </div>
    </section>
</x-layouts.public>
