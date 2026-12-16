{{--
    Faded, slowly moving background for a homepage section (styles: .sx-bg in home/showcase).
    Decorative only: aria-hidden, no pointer events, paused off screen and still under reduced motion.
    $kind: waves | contours | route | fiesta | map | blobs | compass | history
--}}
@php
    $kind = $kind ?? 'blobs';
    // a small seeded random, so the page renders the same every time
    $rnd = function (int $i, int $salt = 0) { $x = sin(($i + 1) * 12.9898 + $salt * 78.233) * 43758.5453; return $x - floor($x); };
@endphp
<div class="sx-bg sx-bg--{{ $kind }}" aria-hidden="true">
@switch($kind)
    @case('waves')
        <span class="sx-blob sx-blob--sun" style="--x:78%;--y:8%"></span>
        <span class="sx-blob sx-blob--sea" style="--x:6%;--y:55%"></span>
        @foreach([[1, 'sx-wave--a'], [2, 'sx-wave--b'], [3, 'sx-wave--c']] as [$n, $cls])
            <svg class="sx-wave {{ $cls }}" viewBox="0 0 2880 120" preserveAspectRatio="none" focusable="false"><path d="M0 {{ 50 + $n * 6 }} Q180 {{ 14 + $n * 8 }} 360 {{ 50 + $n * 6 }} T720 {{ 50 + $n * 6 }} T1080 {{ 50 + $n * 6 }} T1440 {{ 50 + $n * 6 }} T1800 {{ 50 + $n * 6 }} T2160 {{ 50 + $n * 6 }} T2520 {{ 50 + $n * 6 }} T2880 {{ 50 + $n * 6 }} V120 H0 Z"/></svg>
        @endforeach
        @break

    @case('contours')
        @php
            // topographic rings: wobbly circles, each a little larger and turned
            $ring = function (float $r, float $p) {
                $pts = [];
                for ($i = 0; $i < 90; $i++) {
                    $a = $i / 90 * 2 * M_PI;
                    $rr = $r * (1 + .09 * sin(3 * $a + $p) + .05 * sin(5 * $a + 2.1 * $p) + .025 * sin(8 * $a - $p));
                    $pts[] = round(300 + $rr * cos($a), 1) . ' ' . round(300 + $rr * sin($a), 1);
                }
                return 'M' . implode('L', $pts) . 'Z';
            };
        @endphp
        @foreach(['sx-topo--a', 'sx-topo--b'] as $t => $cls)
            <svg class="sx-topo {{ $cls }}" viewBox="0 0 600 600" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.4">
                @for($j = 0; $j < 10; $j++)<path d="{{ $ring(34 + $j * 26, $j * .32 + $t * 1.7) }}"/>@endfor
            </g></svg>
        @endforeach
        <span class="sx-blob sx-blob--sea" style="--x:55%;--y:35%"></span>
        @break

    @case('route')
        @php
            // a dotted trip line through three stops, behind the photo collage and up the gap beside the steps (Catmull-Rom smoothed)
            $p = [[-60, 560], [250, 450], [560, 540], [705, 330], [700, 150], [640, -60]];
            $d = 'M' . $p[0][0] . ' ' . $p[0][1];
            for ($i = 0; $i < count($p) - 1; $i++) {
                $p0 = $p[max(0, $i - 1)]; $p1 = $p[$i]; $p2 = $p[$i + 1]; $p3 = $p[min(count($p) - 1, $i + 2)];
                $d .= sprintf(' C%.0f %.0f %.0f %.0f %d %d', $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6, $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6, $p2[0], $p2[1]);
            }
        @endphp
        <span class="sx-blob sx-blob--sun" style="--x:70%;--y:-15%"></span>
        <svg class="sx-route" viewBox="0 0 1440 640" preserveAspectRatio="xMidYMid slice" focusable="false">
            <path id="sxRoutePath" class="sx-route__line" d="{{ $d }}"/>
            @foreach(array_slice($p, 1, 3) as $k => [$x, $y])
                <g transform="translate({{ $x }} {{ $y }})"><circle class="sx-route__ping" r="18" style="animation-delay:{{ $k * .9 }}s"/><circle class="sx-route__pin" r="6"/></g>
            @endforeach
            <g class="sx-route__plane"><path d="M-14 -9 L16 0 L-14 9 L-8 0 Z"/><animateMotion dur="18s" repeatCount="indefinite" rotate="auto"><mpath href="#sxRoutePath"/></animateMotion></g>
        </svg>
        @break

    @case('fiesta')
        @php
            // banderitas: two strings of small flags, each sagging between posts
            $colors = ['#ef5b3a', '#ffc74a', '#4499cc', '#e84f8a', '#34c38f', '#f87a56'];
            $strings = [];
            foreach ([[18, 70, 0], [54, 56, 1]] as [$y0, $sag, $row]) {
                $flags = [];
                for ($seg = 0; $seg < 4; $seg++) {
                    $x0 = $seg * 360 - ($row ? 180 : 0); $x1 = $x0 + 360; $cx = $x0 + 180; $cy = $y0 + $sag;
                    for ($t = .1; $t < .95; $t += .16) {
                        $x = (1 - $t) ** 2 * $x0 + 2 * (1 - $t) * $t * $cx + $t ** 2 * $x1;
                        $y = (1 - $t) ** 2 * $y0 + 2 * (1 - $t) * $t * $cy + $t ** 2 * $y0;
                        $flags[] = [round($x, 1), round($y, 1)];
                    }
                }
                $line = '';
                for ($seg = -1; $seg < 5; $seg++) { $x0 = $seg * 360 - ($row ? 180 : 0); $line .= "M$x0 $y0 Q" . ($x0 + 180) . ' ' . ($y0 + $sag) . ' ' . ($x0 + 360) . " $y0 "; }
                $strings[] = [$line, $flags, $row];
            }
        @endphp
        <div class="sx-glow"></div>
        <div class="sx-glow sx-glow--b"></div>
        <svg class="sx-bunting" viewBox="0 0 1440 170" preserveAspectRatio="xMidYMin slice" focusable="false">
            @foreach($strings as [$line, $flags, $row])
                <g class="sx-bunting__row sx-bunting__row--{{ $row }}">
                    <path class="sx-bunting__line" d="{{ $line }}"/>
                    @foreach($flags as $i => [$x, $y])
                        <g transform="translate({{ $x }} {{ $y }})"><path class="sx-flag" d="M-13 0H13L0 28Z" fill="{{ $colors[($i + $row * 3) % count($colors)] }}" style="animation-delay:-{{ round($rnd($i, $row) * 4, 2) }}s;animation-duration:{{ round(3 + $rnd($i, $row + 5) * 2.5, 2) }}s"/></g>
                    @endforeach
                </g>
            @endforeach
        </svg>
        @for($i = 0; $i < 18; $i++)
            <span class="sx-confetti" style="--l:{{ round($rnd($i, 9) * 100, 1) }}%;--s:{{ round(5 + $rnd($i, 3) * 6) }}px;--c:{{ $colors[$i % count($colors)] }};animation-duration:{{ round(16 + $rnd($i, 4) * 14, 1) }}s;animation-delay:-{{ round($rnd($i, 7) * 30, 1) }}s"></span>
        @endfor
        @break

    @case('map')
        {{-- the islands, with a light passing over them and a few places pinging (Web Mercator, as public/images/ph-map-outline.svg) --}}
        <div class="sx-map">
            <span class="sx-map__land"></span>
            @foreach([[37.9, 29.3], [41.9, 40.3], [25.7, 60.7], [51.5, 56.1], [71.6, 66.0], [93.8, 68.7], [87.7, 84.5]] as $k => [$x, $y])
                <span class="sx-map__pin" style="left:{{ $x }}%;top:{{ $y }}%;animation-delay:{{ $k * .7 }}s"></span>
            @endforeach
        </div>
        <span class="sx-blob sx-blob--sea" style="--x:-8%;--y:20%"></span>
        @break

    @case('compass')
        <svg class="sx-compass" viewBox="-300 -300 600 600" focusable="false">
            <g fill="none" stroke="currentColor">
                <circle r="286" stroke-width="1.5"/><circle r="250" stroke-width="1"/><circle r="150" stroke-width="1" stroke-dasharray="3 7"/>
                @for($i = 0; $i < 72; $i++)
                    @php $a = deg2rad($i * 5); $r0 = $i % 18 === 0 ? 232 : ($i % 2 ? 244 : 238); @endphp
                    <line x1="{{ round($r0 * cos($a), 1) }}" y1="{{ round($r0 * sin($a), 1) }}" x2="{{ round(250 * cos($a), 1) }}" y2="{{ round(250 * sin($a), 1) }}" stroke-width="{{ $i % 18 === 0 ? 2.5 : 1 }}"/>
                @endfor
            </g>
            <g fill="currentColor">
                <path d="M0 -220L22 -22L0 0Z" opacity=".9"/><path d="M0 -220L-22 -22L0 0Z" opacity=".45"/>
                <path d="M0 220L-22 22L0 0Z" opacity=".9"/><path d="M0 220L22 22L0 0Z" opacity=".45"/>
                <path d="M220 0L22 22L0 0Z" opacity=".9"/><path d="M220 0L22 -22L0 0Z" opacity=".45"/>
                <path d="M-220 0L-22 -22L0 0Z" opacity=".9"/><path d="M-220 0L-22 22L0 0Z" opacity=".45"/>
                <g transform="rotate(45)" opacity=".5"><path d="M0 -140L12 -12L0 0Z"/><path d="M0 140L-12 12L0 0Z"/><path d="M140 0L12 12L0 0Z"/><path d="M-140 0L-12 -12L0 0Z"/></g>
            </g>
        </svg>
        <span class="sx-blob sx-blob--sun" style="--x:12%;--y:30%"></span>
        <span class="sx-blob sx-blob--coral" style="--x:80%;--y:55%"></span>
        @break

    @case('history')
        @php
            // an old chart's graticule: meridians that lean away from the middle, parallels that sag a little
            $grat = '';
            for ($i = -2; $i <= 18; $i++) { $x = $i * 90; $lean = ($x - 720) * .09; $grat .= sprintf('M%d -40Q%.0f 450 %.0f 940', $x, $x + $lean * .5, $x + $lean); }
            for ($j = 0; $j <= 9; $j++) { $y = $j * 100 - 20; $grat .= sprintf('M-60 %dQ720 %d 1500 %d', $y, $y + 46, $y); }
        @endphp
        <svg class="sx-grat" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" focusable="false"><path d="{{ $grat }}"/></svg>
        <span class="sx-blob sx-blob--sun" style="--x:8%;--y:18%"></span>
        <span class="sx-blob sx-blob--coral" style="--x:88%;--y:88%"></span>
        @break

    @default
        <span class="sx-blob sx-blob--sea" style="--x:-6%;--y:-10%"></span>
        <span class="sx-blob sx-blob--sun" style="--x:62%;--y:30%"></span>
        <span class="sx-blob sx-blob--coral" style="--x:30%;--y:70%"></span>
@endswitch
</div>
