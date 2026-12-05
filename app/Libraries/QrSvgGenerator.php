<?php

namespace App\Libraries;

use RuntimeException;

class QrSvgGenerator
{
    private const VERSION_SPECS = [
        1  => [26, 10, [[1, 16]], []],
        2  => [44, 16, [[1, 28]], [6, 18]],
        3  => [70, 26, [[1, 44]], [6, 22]],
        4  => [100, 18, [[2, 32]], [6, 26]],
        5  => [134, 24, [[2, 43]], [6, 30]],
        6  => [172, 16, [[4, 27]], [6, 34]],
        7  => [196, 18, [[4, 31]], [6, 22, 38]],
        8  => [242, 22, [[2, 38], [2, 39]], [6, 24, 42]],
        9  => [292, 22, [[3, 36], [2, 37]], [6, 26, 46]],
        10 => [346, 26, [[4, 43], [1, 44]], [6, 28, 50]],
    ];

    public static function renderSvg(string $text, int $px = 220): string
    {
        $matrix = self::encodeMatrix($text);
        $size   = count($matrix);
        $quiet  = 4;
        $vbSize = $size + ($quiet * 2);

        $paths = [];
        for ($r = 0; $r < $size; $r++) {
            $runStart = -1;
            for ($c = 0; $c <= $size; $c++) {
                $dark = ($c < $size) && ($matrix[$r][$c] === 1);
                if ($dark && $runStart === -1) {
                    $runStart = $c;
                } elseif (! $dark && $runStart !== -1) {
                    $w       = $c - $runStart;
                    $x       = $runStart + $quiet;
                    $y       = $r + $quiet;
                    $paths[] = "M{$x},{$y}h{$w}v1h-{$w}z";
                    $runStart = -1;
                }
            }
        }

        $d = implode('', $paths);
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $vbSize . ' ' . $vbSize . '" width="' . $px . '" height="' . $px . '" role="img" aria-label="Kode QR Pembayaran QRIS" shape-rendering="crispEdges">'
            . '<rect width="' . $vbSize . '" height="' . $vbSize . '" fill="#ffffff"/>'
            . '<path d="' . $d . '" fill="#0f172a"/>'
            . '</svg>';
    }

    public static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len   = count($bytes);

        $version = null;
        foreach (self::VERSION_SPECS as $v => $spec) {
            $dataCap = 0;
            foreach ($spec[2] as [$cnt, $perBlock]) {
                $dataCap += $cnt * $perBlock;
            }
            $headerBits = 4 + ($v <= 9 ? 8 : 16);
            if ($headerBits + ($len * 8) <= $dataCap * 8) {
                $version = $v;
                break;
            }
        }

        if ($version === null) {
            throw new RuntimeException('Data too long for QR Version 10 ECC-M.');
        }

        [$totalCw, $ecPerBlock, $groups, $alignCoords] = self::VERSION_SPECS[$version];
        $dataCap = 0;
        foreach ($groups as [$cnt, $perBlock]) {
            $dataCap += $cnt * $perBlock;
        }

        $bits = [];
        self::appendBits($bits, 0b0100, 4);
        self::appendBits($bits, $len, $version <= 9 ? 8 : 16);
        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $maxDataBits = $dataCap * 8;
        $term        = min(4, $maxDataBits - count($bits));
        self::appendBits($bits, 0, $term);
        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        $padToggle = true;
        while (count($bits) < $maxDataBits) {
            self::appendBits($bits, $padToggle ? 0xEC : 0x11, 8);
            $padToggle = ! $padToggle;
        }

        $dataBytes = [];
        for ($i = 0; $i < $dataCap; $i++) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[($i * 8) + $b];
            }
            $dataBytes[] = $val;
        }

        $gen        = self::rsGenerator($ecPerBlock);
        $dataBlocks = [];
        $ecBlocks   = [];
        $offset     = 0;
        $maxDataLen = 0;

        foreach ($groups as [$cnt, $perBlock]) {
            $maxDataLen = max($maxDataLen, $perBlock);
            for ($b = 0; $b < $cnt; $b++) {
                $blk          = array_slice($dataBytes, $offset, $perBlock);
                $offset      += $perBlock;
                $dataBlocks[] = $blk;
                $ecBlocks[]   = self::rsCompute($blk, $gen);
            }
        }

        $finalBytes = [];
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$i])) {
                    $finalBytes[] = $blk[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                $finalBytes[] = $ec[$i];
            }
        }

        $stream = [];
        foreach ($finalBytes as $byte) {
            self::appendBits($stream, $byte, 8);
        }

        $size     = 21 + (4 * ($version - 1));
        $modules  = array_fill(0, $size, array_fill(0, $size, 0));
        $function = array_fill(0, $size, array_fill(0, $size, false));

        self::placeFinder($modules, $function, 0, 0);
        self::placeFinder($modules, $function, 0, $size - 7);
        self::placeFinder($modules, $function, $size - 7, 0);
        self::placeAlignment($modules, $function, $size, $alignCoords);
        self::placeTimingAndDark($modules, $function, $size);
        self::reserveFormatAndVersion($function, $size, $version);
        self::placeDataBits($modules, $function, $size, $stream);

        $bestMask    = 0;
        $bestScore   = PHP_INT_MAX;
        $bestModules = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $function, $size, $mask);
            self::drawFormatBits($candidate, $size, $mask);
            if ($version >= 7) {
                self::drawVersionBits($candidate, $size, $version);
            }
            $score = self::penaltyScore($candidate, $size);
            if ($score < $bestScore) {
                $bestScore   = $score;
                $bestMask    = $mask;
                $bestModules = $candidate;
            }
        }

        return $bestModules;
    }

    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function rsGenerator(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $root = self::gfPow($i);
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $idx => $coef) {
                $next[$idx]     ^= $coef;
                $next[$idx + 1] ^= self::gfMul($coef, $root);
            }
            $poly = $next;
        }
        return $poly;
    }

    private static function rsCompute(array $data, array $gen): array
    {
        $ecLen = count($gen) - 1;
        $rem   = array_fill(0, $ecLen, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[]  = 0;
            for ($j = 0; $j < $ecLen; $j++) {
                $rem[$j] ^= self::gfMul($gen[$j + 1], $factor);
            }
        }
        return $rem;
    }

    private static function gfPow(int $exp): int
    {
        $x = 1;
        for ($i = 0; $i < $exp; $i++) {
            $x = ($x << 1) ^ (($x & 0x80) ? 0x11D : 0);
        }
        return $x;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $carry = $a & 0x80;
            $a     = ($a << 1) & 0xFF;
            if ($carry !== 0) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $res;
    }

    private static function placeFinder(array &$modules, array &$function, int $row, int $col): void
    {
        $size = count($modules);
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $row + $dr;
                $c = $col + $dc;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $dist = max(abs($dr - 3), abs($dc - 3));
                $modules[$r][$c]  = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                $function[$r][$c] = true;
            }
        }
    }

    private static function placeAlignment(array &$modules, array &$function, int $size, array $coords): void
    {
        foreach ($coords as $r) {
            foreach ($coords as $c) {
                $inTopLeft     = ($r <= 8 && $c <= 8);
                $inTopRight    = ($r <= 8 && $c >= $size - 9);
                $inBottomLeft  = ($r >= $size - 9 && $c <= 8);
                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dist = max(abs($dr), abs($dc));
                        $modules[$r + $dr][$c + $dc]  = ($dist !== 1) ? 1 : 0;
                        $function[$r + $dr][$c + $dc] = true;
                    }
                }
            }
        }
    }

    private static function placeTimingAndDark(array &$modules, array &$function, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $bit                  = ($i % 2 === 0) ? 1 : 0;
            $modules[6][$i]       = $bit;
            $function[6][$i]      = true;
            $modules[$i][6]       = $bit;
            $function[$i][6]      = true;
        }
        $modules[$size - 8][8]  = 1;
        $function[$size - 8][8] = true;
    }

    private static function reserveFormatAndVersion(array &$function, int $size, int $version): void
    {
        for ($i = 0; $i < 9; $i++) {
            $function[8][$i] = true;
            $function[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $function[8][$size - 1 - $i] = true;
            $function[$size - 1 - $i][8] = true;
        }
        if ($version >= 7) {
            for ($i = 0; $i < 18; $i++) {
                $r                        = intdiv($i, 3);
                $c                        = $size - 11 + ($i % 3);
                $function[$r][$c]         = true;
                $function[$c][$r]         = true;
            }
        }
    }

    private static function placeDataBits(array &$modules, array $function, int $size, array $stream): void
    {
        $idx   = 0;
        $total = count($stream);
        $up    = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $up ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $right - $dx;
                    if (! $function[$r][$c]) {
                        $modules[$r][$c] = ($idx < $total) ? $stream[$idx] : 0;
                        $idx++;
                    }
                }
            }
            $up = ! $up;
        }
    }

    private static function applyMask(array $modules, array $function, int $size, int $mask): array
    {
        $out = $modules;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($function[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $out[$r][$c] ^= 1;
                }
            }
        }
        return $out;
    }

    private static function drawFormatBits(array &$modules, int $size, int $mask): void
    {
        $data = (0b00 << 3) | $mask;
        $d    = $data << 10;
        while (($len = strlen(decbin($d))) >= 11) {
            $d ^= (0x537 << ($len - 11));
        }
        $bits = (($data << 10) | $d) ^ 0x5412;

        for ($i = 0; $i < 6; $i++) {
            $bit                  = ($bits >> (14 - $i)) & 1;
            $modules[8][$i]       = $bit;
            $modules[$i][8]       = ($bits >> $i) & 1;
        }
        $modules[8][7] = ($bits >> 8) & 1;
        $modules[8][8] = ($bits >> 7) & 1;
        $modules[7][8] = ($bits >> 6) & 1;

        for ($i = 0; $i < 7; $i++) {
            $modules[$size - 1 - $i][8] = ($bits >> (14 - $i)) & 1;
        }
        for ($i = 0; $i < 8; $i++) {
            $modules[8][$size - 8 + $i] = ($bits >> (7 - $i)) & 1;
        }
    }

    private static function drawVersionBits(array &$modules, int $size, int $version): void
    {
        $d = $version << 12;
        while (($len = strlen(decbin($d))) >= 13) {
            $d ^= (0x1F25 << ($len - 13));
        }
        $bits = ($version << 12) | $d;

        for ($i = 0; $i < 18; $i++) {
            $bit              = ($bits >> $i) & 1;
            $r                = intdiv($i, 3);
            $c                = $size - 11 + ($i % 3);
            $modules[$r][$c]  = $bit;
            $modules[$c][$r]  = $bit;
        }
    }

    private static function penaltyScore(array $modules, int $size): int
    {
        $score = 0;
        for ($r = 0; $r < $size; $r++) {
            $runColor = $modules[$r][0];
            $runLen   = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($modules[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$r][$c];
                    $runLen   = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }

        for ($c = 0; $c < $size; $c++) {
            $runColor = $modules[0][$c];
            $runLen   = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($modules[$r][$c] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $score += 3 + ($runLen - 5);
                    }
                    $runColor = $modules[$r][$c];
                    $runLen   = 1;
                }
            }
            if ($runLen >= 5) {
                $score += 3 + ($runLen - 5);
            }
        }

        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $sum = $modules[$r][$c] + $modules[$r][$c + 1] + $modules[$r + 1][$c] + $modules[$r + 1][$c + 1];
                if ($sum === 0 || $sum === 4) {
                    $score += 3;
                }
            }
        }

        $patA = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
        $patB = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - 11; $c++) {
                $sliceH = array_slice($modules[$r], $c, 11);
                if ($sliceH === $patA || $sliceH === $patB) {
                    $score += 40;
                }
            }
        }
        for ($c = 0; $c < $size; $c++) {
            for ($r = 0; $r <= $size - 11; $r++) {
                $sliceV = [];
                for ($k = 0; $k < 11; $k++) {
                    $sliceV[] = $modules[$r + $k][$c];
                }
                if ($sliceV === $patA || $sliceV === $patB) {
                    $score += 40;
                }
            }
        }

        $dark = 0;
        foreach ($modules as $row) {
            $dark += array_sum($row);
        }
        $pct   = ($dark * 100) / ($size * $size);
        $prev5 = (int) floor($pct / 5) * 5;
        $next5 = (int) ceil($pct / 5) * 5;
        $score += min((int) (abs($prev5 - 50) / 5), (int) (abs($next5 - 50) / 5)) * 10;

        return $score;
    }
}
