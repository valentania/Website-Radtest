<?php

namespace App\Services;

class SvgChart
{
    /** Grafik garis sebagai data URI SVG. Hanya angka yang masuk ke SVG. */
    public static function line(array $labels, array $values, string $color, string $unit): string
    {
        $w = 680;
        $h = 220;
        $l = 52;
        $r = 12;
        $t = 22;
        $b = 30;
        $pw = $w - $l - $r;
        $ph = $h - $t - $b;
        $n = count($values);

        $nums = array_values(array_filter($values, fn ($v) => $v !== null));
        $max = $nums ? max($nums) : 0;
        $max = $max > 0 ? (float) $max : 1.0;
        $mag = pow(10, floor(log10($max)));
        $top = ceil($max / $mag) * $mag;

        $x = fn ($i) => $l + ($n > 1 ? $pw * $i / ($n - 1) : $pw / 2);
        $y = fn ($v) => $t + $ph - ($v / $top) * $ph;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        $svg .= '<rect width="' . $w . '" height="' . $h . '" fill="#FFFFFF"/>';
        $svg .= '<text x="' . $l . '" y="12" font-size="9" fill="#64748B" font-family="DejaVu Sans">' . htmlspecialchars($unit, ENT_XML1) . '</text>';

        for ($k = 0; $k <= 4; $k++) {
            $val = $top * $k / 4;
            $yy = round($y($val), 1);
            $svg .= '<line x1="' . $l . '" y1="' . $yy . '" x2="' . ($w - $r) . '" y2="' . $yy . '" stroke="#E2E8F0" stroke-width="1"/>';
            $svg .= '<text x="' . ($l - 6) . '" y="' . ($yy + 3) . '" font-size="9" text-anchor="end" fill="#64748B" font-family="DejaVu Sans">' . htmlspecialchars(rtrim(rtrim(number_format($val, 1, '.', ''), '0'), '.'), ENT_XML1) . '</text>';
        }

        $step = max(1, (int) ceil($n / 8));
        foreach ($labels as $i => $label) {
            if ($i % $step === 0) {
                $svg .= '<text x="' . round($x($i), 1) . '" y="' . ($h - 12) . '" font-size="9" text-anchor="middle" fill="#64748B" font-family="DejaVu Sans">' . (int) $label . '</text>';
            }
        }
        $svg .= '<text x="' . ($l + $pw / 2) . '" y="' . ($h - 1) . '" font-size="8" text-anchor="middle" fill="#64748B" font-family="DejaVu Sans">seconds since test start</text>';

        $pts = [];
        foreach ($values as $i => $v) {
            if ($v !== null) {
                $pts[] = round($x($i), 1) . ',' . round($y((float) $v), 1);
            }
        }
        if (count($pts) > 1) {
            $svg .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . $color . '" stroke-width="2"/>';
        }
        if ($n <= 40) {
            foreach ($pts as $p) {
                [$cx, $cy] = explode(',', $p);
                $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="2.5" fill="' . $color . '"/>';
            }
        }

        $svg .= '</svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
