@props(['lift' => false])
{{--
    <x-seasonal.christmas />  -  the platform-wide Christmas layer.

    Included ONCE by each root document (layouts/app, layouts/vendor, components/admin-layout), never by individual
    pages, so every customer / vendor / admin page and every auth page shares this single copy.

    * The server decides: when App\Services\Seasonal\ChristmasSeason says the season is off (outside 18 Dec - 2 Jan
      in Africa/Accra, or CHRISTMAS_ENABLED=false) this renders NOTHING and its CSS/JS are never requested.
    * Purely decorative: aria-hidden layers, pointer-events:none, position:fixed (no layout shift). The only
      interactive element is the small "festive effects" switch (WCAG 2.2.2: a way to stop moving content).
    * Styling lives in resources/css/christmas.css, behaviour in resources/js/christmas.js (separate Vite entries,
      so they are not part of the app bundle).
    * The inline position/pointer styles below keep the layers harmless in the instant before the stylesheet applies.
    * `lift`: raise the lights and sleigh above a page's own fixed z-50 header (the public layout has one);
      the vendor and admin layouts leave it off.
--}}
@if (app(\App\Services\Seasonal\ChristmasSeason::class)->isActive())
    @once('xtra4u-christmas')
        @vite(['resources/css/christmas.css', 'resources/js/christmas.js'])

        @php
            // Deterministic (no randomness): identical markup for everyone, cache-friendly, easy to reason about.
            $flakeCount = 40;
            $flakeSizes = [3, 4, 5, 6, 4, 8, 5, 3, 6, 4];
        @endphp

        <div class="xmas" data-xmas-root @if ($lift) data-xmas-lift @endif style="display:contents">
            <div class="xmas-decor" aria-hidden="true" style="display:contents">
                <div class="xmas-snow" style="position:fixed;inset:0;pointer-events:none">
                    @for ($i = 0; $i < $flakeCount; $i++)
                        @php
                            $dur = 12 + (($i * 7) % 11) * 1.4;         // 12 - 26s per fall
                            $delay = -(($i * 5.3) % $dur);              // negative: the screen is already snowing on load
                            $left = fmod($i * 61.803, 100);             // golden-ratio spread across the width
                            $size = $flakeSizes[$i % count($flakeSizes)];
                            $sway = 14 + (($i * 13) % 5) * 9;           // 14 - 50px side-to-side
                            $opacity = 0.62 + (($i * 3) % 5) * 0.08;
                            $swayDur = 4 + (($i * 3) % 4);              // 4 - 7s
                        @endphp
                        <i style="--l:{{ number_format($left, 2, '.', '') }}%;--s:{{ $size }}px;--d:{{ number_format($dur, 1, '.', '') }}s;--dl:{{ number_format($delay, 1, '.', '') }}s;--w:{{ $sway }}px;--o:{{ number_format($opacity, 2, '.', '') }};--sd:{{ $swayDur }}s;--y:{{ ($i * 23) % 96 }}"></i>
                    @endfor
                </div>

                <div class="xmas-lights" style="position:fixed;top:0;left:0;right:0;pointer-events:none">
                    @for ($i = 0; $i < 56; $i++)
                        <span class="xmas-cell{{ $i % 9 === 4 ? ' xmas-orn' : '' }}"><i></i></span>
                    @endfor
                </div>

                <div class="xmas-sleigh" style="position:fixed;top:30px;left:0;pointer-events:none">
                    <svg class="xmas-sleigh-art" viewBox="0 0 130 52" width="104" height="42" focusable="false">
                        {{-- original artwork: harness, reindeer, sleigh, Santa, gift sack --}}
                        <path d="M66 29 H90" stroke="#f5c451" stroke-width="1.2" fill="none"/>
                        <g stroke="#6e4430" stroke-width="2.4" stroke-linecap="round" fill="none">
                            <path d="M90 35 L85 46M95 36 L100 46M107 36 L114 43M111 35 L120 39"/>
                        </g>
                        <ellipse cx="101" cy="30" rx="13" ry="7" fill="#8a5a3c"/>
                        <path d="M110 27 L116 16 Q122 13 125 18 L121 23 Q117 25 113 28Z" fill="#8a5a3c"/>
                        <circle cx="125" cy="18.5" r="2.2" fill="#ff4d4d"/>
                        <path d="M116 14 L114 6M114 9 L110 7M118 13 L122 6M120 9 L125 8" stroke="#7a4a2e" stroke-width="1.6" stroke-linecap="round" fill="none"/>
                        <path d="M8 22 H60 Q66 22 66 28 V34 Q66 40 60 40 H14 Q8 40 8 34 Z" fill="#e0453a"/>
                        <path d="M8 30 H66" stroke="#f5c451" stroke-width="2"/>
                        <path d="M4 46 H62 Q75 46 72 35" stroke="#f5c451" stroke-width="3" stroke-linecap="round" fill="none"/>
                        <path d="M20 40 V46M50 40 V46" stroke="#f5c451" stroke-width="2"/>
                        <circle cx="19" cy="19" r="8" fill="#8b5cf6"/>
                        <path d="M15 12 Q19 9 23 12" stroke="#f5c451" stroke-width="2" fill="none" stroke-linecap="round"/>
                        <path d="M30 22 Q38 11 47 22Z" fill="#e0453a"/>
                        <circle cx="38" cy="14" r="6" fill="#f8d9b8"/>
                        <path d="M32 16 Q38 27 44 16Z" fill="#fff"/>
                        <path d="M32 12 Q38 1 45 9 L43 13Z" fill="#e0453a"/>
                        <circle cx="46" cy="8.5" r="2.3" fill="#fff"/>
                    </svg>
                </div>

                <div class="xmas-greet" style="position:fixed;left:0;right:0;pointer-events:none">
                    <span data-xmas-greeting>Season&rsquo;s Greetings from XTRA4U</span>
                </div>
            </div>

            <button type="button" class="xmas-toggle" data-xmas-toggle aria-pressed="true" aria-label="Festive effects" title="Festive effects: on">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
                    <path d="M12 3v18M4.2 7.5l15.6 9M19.8 7.5l-15.6 9M9.5 4.5 12 7l2.5-2.5M9.5 19.5 12 17l2.5 2.5"/>
                </svg>
            </button>
        </div>
        <script>try{if(localStorage.getItem('xtra4u.christmas')==='off'){document.querySelector('[data-xmas-root]').classList.add('is-off')}}catch(e){}</script>
    @endonce
@endif
