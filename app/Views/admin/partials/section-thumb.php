<?php
/** Tiny wireframe of a section layout for the "Add section" gallery. Var: $kind */
$N = '#093561'; $L = '#D5DEEA'; $S = '#EDF2F8'; $R = '#DC0D1D';
$line = static fn ($x, $y, $w, $c = '#D5DEEA', $h = 4) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"2\" fill=\"$c\"/>";
$box = static fn ($x, $y, $w, $h, $c = '#EDF2F8', $r = 4) => "<rect x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$r\" fill=\"$c\"/>";
$head = $line(12, 10, 22, $R, 3) . $line(12, 17, 58, $N, 6);
$out = '';
switch ($kind) {
    case 'slider':
        $out = $box(0, 6, 184, 58, '#C9D4E3', 0) . "<path d=\"M0 50 L50 30 L90 46 L130 22 L184 44 L184 64 L0 64Z\" fill=\"#AFC0D6\"/>"
            . "<circle cx=\"14\" cy=\"35\" r=\"6\" fill=\"#fff\"/><circle cx=\"170\" cy=\"35\" r=\"6\" fill=\"#fff\"/>"
            . "<circle cx=\"84\" cy=\"71\" r=\"2.5\" fill=\"$R\"/><circle cx=\"92\" cy=\"71\" r=\"2.5\" fill=\"$L\"/><circle cx=\"100\" cy=\"71\" r=\"2.5\" fill=\"$L\"/>";
        break;
    case 'header':
        $out = $line(12, 12, 30, $L, 3) . $line(12, 22, 70, $N, 8) . $line(12, 36, 86) . $line(12, 44, 64) . $box(12, 54, 30, 9, $R, 5) . $box(112, 12, 60, 52, $S, 6);
        break;
    case 'split-form':
        $out = $line(12, 12, 30, $R, 3) . $line(12, 20, 80, $N, 7) . $line(12, 31, 66, $N, 7) . $line(12, 44, 80) . $box(12, 54, 28, 9, $R, 5) . $box(44, 54, 28, 9, $L, 5)
            . $box(110, 10, 62, 56, '#fff', 6) . "<rect x=\"110\" y=\"10\" width=\"62\" height=\"56\" rx=\"6\" fill=\"none\" stroke=\"$L\"/>" . $box(118, 20, 46, 7, $S, 3) . $box(118, 31, 46, 7, $S, 3) . $box(118, 42, 46, 7, $S, 3) . $box(118, 53, 46, 7, $R, 3);
        break;
    case 'text':
        $out = $line(40, 10, 60, $N, 6) . $line(40, 22, 104) . $line(40, 30, 100) . $line(40, 38, 104) . $line(40, 46, 80) . $line(40, 56, 96) . $line(40, 64, 70);
        break;
    case 'split':
        $out = $box(12, 10, 66, 56, $S, 6) . $line(92, 16, 24, $R, 3) . $line(92, 24, 70, $N, 6) . $line(92, 36, 76) . $line(92, 44, 70) . $line(92, 52, 74) . $box(92, 60, 28, 7, $R, 4);
        break;
    case 'cards': case 'cards4': case 'cards6':
        $n = $kind === 'cards4' ? 4 : ($kind === 'cards6' ? 3 : 3);
        $out = $head;
        $w = (160 - ($n - 1) * 6) / $n;
        for ($i = 0; $i < $n; $i++) {
            $x = 12 + $i * ($w + 6);
            $out .= $box($x, 30, $w, 36, $S, 5) . "<circle cx=\"" . ($x + 9) . "\" cy=\"40\" r=\"5\" fill=\"$L\"/>" . $line($x + 5, 50, $w - 14, $N, 3) . $line($x + 5, 57, $w - 10);
        }
        break;
    case 'list':
        $out = $box(12, 8, 98, 60, $S, 6) . $line(20, 14, 50, $N, 6);
        for ($i = 0; $i < 4; $i++) {
            $out .= "<circle cx=\"24\" cy=\"" . (30 + $i * 10) . "\" r=\"3\" fill=\"$R\"/>" . $line(31, 28 + $i * 10, 66);
        }
        $out .= $box(116, 8, 56, 60, '#E3EDF9', 6) . $line(124, 20, 30, $N, 4) . $line(124, 30, 40) . $line(124, 38, 36);
        break;
    case 'faq':
        $out = $head;
        for ($i = 0; $i < 4; $i++) {
            $out .= $box(12, 30 + $i * 10, 160, 8, $S, 3) . $line(18, 32 + $i * 10, 80 - $i * 8, $N, 3) . $line(164, 32 + $i * 10, 4, $L, 4);
        }
        break;
    case 'stats':
        $out = $line(56, 10, 72, $N, 6);
        for ($i = 0; $i < 4; $i++) {
            $out .= $line(18 + $i * 40, 30, 24, $N, 12) . $line(14 + $i * 40, 50, 32);
        }
        break;
    case 'facts':
        $out = $head;
        for ($i = 0; $i < 4; $i++) {
            $out .= $line(12, 32 + $i * 9, 40, $N, 4) . $line(62, 32 + $i * 9, 80) . "<rect x=\"12\" y=\"" . (38 + $i * 9) . "\" width=\"160\" height=\"1\" fill=\"$L\"/>";
        }
        break;
    case 'cta':
        $out = $box(8, 12, 168, 52, $N, 8) . $line(20, 26, 70, '#fff', 7) . $line(20, 40, 90, '#6B8BB3', 4) . $box(124, 30, 42, 12, $R, 6);
        break;
    case 'gallery':
        for ($i = 0; $i < 6; $i++) {
            $out .= $box(12 + ($i % 3) * 54, 10 + intdiv($i, 3) * 30, 50, 26, $S, 4);
        }
        break;
    case 'logos':
        $out = $line(60, 12, 64, $R, 3);
        for ($i = 0; $i < 6; $i++) {
            $out .= $box(8 + $i * 29, 30, 24, 20, $S, 4);
        }
        break;
    case 'tiles':
        $out = $head;
        for ($i = 0; $i < 4; $i++) {
            $out .= $box(12 + $i * 41, 28, 37, 40, $S, 5) . $box(12 + $i * 41, 54, 37, 14, '#C9D4E3', 0) . $line(16 + $i * 41, 59, 24, '#fff', 3);
        }
        break;
    case 'steps':
        $out = $head . "<rect x=\"14\" y=\"46\" width=\"156\" height=\"2\" fill=\"$L\"/><rect x=\"14\" y=\"46\" width=\"80\" height=\"2\" fill=\"$R\"/>";
        for ($i = 0; $i < 7; $i++) {
            $out .= "<circle cx=\"" . (14 + $i * 26) . "\" cy=\"47\" r=\"4\" fill=\"" . ($i < 4 ? $R : '#fff') . "\" stroke=\"" . ($i < 4 ? $R : $L) . "\"/>" . $line(8 + $i * 26, 56, 12);
        }
        break;
    case 'split-list':
        $out = $box(12, 10, 56, 56, $S, 6) . $line(80, 12, 60, $N, 6);
        for ($i = 0; $i < 6; $i++) {
            $x = 80 + ($i % 2) * 48; $y = 26 + intdiv($i, 2) * 14;
            $out .= "<circle cx=\"" . ($x + 4) . "\" cy=\"" . ($y + 3) . "\" r=\"4\" fill=\"$L\"/>" . $line($x + 11, $y + 1, 30, $N, 3);
        }
        break;
    case 'mosaic':
        $out = $box(12, 8, 40, 60, $S, 5) . $box(56, 8, 40, 28, $S, 5) . $box(56, 40, 40, 28, $S, 5) . $line(108, 14, 60, $N, 6)
            . "<circle cx=\"111\" cy=\"32\" r=\"2.5\" fill=\"$R\"/>" . $line(118, 30, 50) . "<circle cx=\"111\" cy=\"42\" r=\"2.5\" fill=\"$R\"/>" . $line(118, 40, 46) . "<circle cx=\"111\" cy=\"52\" r=\"2.5\" fill=\"$R\"/>" . $line(118, 50, 50);
        break;
    case 'latest':
        $out = $head . $box(12, 30, 62, 8, $S, 3) . $box(12, 42, 62, 8, $S, 3) . $box(12, 54, 62, 8, $S, 3)
            . $box(82, 30, 42, 36, $S, 5) . $box(130, 30, 42, 36, $S, 5);
        break;
    case 'form':
        $out = $head . $box(12, 30, 76, 9, $S, 4) . $box(96, 30, 76, 9, $S, 4) . $box(12, 44, 76, 9, $S, 4) . $box(96, 44, 76, 9, $S, 4) . $box(12, 58, 50, 9, $R, 5);
        break;
    default:
        $out = $head . $line(12, 34, 140) . $line(12, 42, 120);
}
?>
<svg viewBox="0 0 184 76" aria-hidden="true" focusable="false"><?= $out ?></svg>
