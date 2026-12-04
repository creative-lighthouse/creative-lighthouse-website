<?php

namespace App\Services;

use SilverStripe\Assets\Image;
use SilverStripe\Versioned\Versioned;

/**
 * Generierte Platzhalterbilder in den Farben eines Bereichs: diagonaler Verlauf mit weichen Lichtkreisen.
 *
 * - generate(): neues Bild (für Beispiel-Einträge im Setup-Task)
 * - forTheme(): wiederverwendbarer Platzhalter für Einträge ohne Titelbild. Pro Bereich gibt es einige
 *   Varianten mit unterschiedlichem Seitenverhältnis; sie werden beim ersten Bedarf erzeugt und danach
 *   aus dem Ordner „Portfolio/Platzhalter“ wiederverwendet.
 */
class PlaceholderImage
{
    public const PALETTES = [
        'collective' => [[255, 49, 49], [137, 0, 116], [255, 190, 120]],
        'verein' => [[6, 197, 0], [0, 5, 137], [150, 240, 220]],
    ];

    /** Seitenverhältnisse [Breite, Höhe] der Varianten – sorgt für Abwechslung in der Masonry */
    private const VARIANTS = [[16, 10], [4, 5], [1, 1], [3, 2], [4, 3], [5, 6]];

    private const FOLDER = 'Portfolio/Platzhalter';

    /** @var array<string, Image> */
    private static array $cache = [];

    /**
     * Platzhalter für einen Bereich; $seed (z. B. die ID des Eintrags) wählt die Variante.
     */
    public static function forTheme(?string $theme, int $seed = 0): Image
    {
        $theme = isset(self::PALETTES[$theme]) ? $theme : 'verein';
        $variant = abs($seed) % count(self::VARIANTS);
        $name = "$theme-$variant";

        if (isset(self::$cache[$name])) {
            return self::$cache[$name];
        }

        $filename = self::FOLDER . "/$name.jpg";
        $image = Versioned::withVersionedMode(function () use ($filename) {
            Versioned::set_stage(Versioned::DRAFT);
            return Image::get()->filter('FileFilename', $filename)->first();
        });

        if (!$image || !$image->exists()) {
            [$w, $h] = self::VARIANTS[$variant];
            $image = self::generate($theme, $name, 1600, (int) round(1600 * $h / $w), self::FOLDER);
        } elseif (!$image->isPublished()) {
            $image->publishSingle();
        }

        return self::$cache[$name] = $image;
    }

    /**
     * Erzeugt ein neues, veröffentlichtes Platzhalterbild. Gleicher $name ergibt dasselbe Motiv.
     */
    public static function generate(string $theme, string $name, int $width, int $height, string $folder = 'Portfolio/Beispiele'): Image
    {
        [$a, $b, $light] = self::PALETTES[$theme] ?? self::PALETTES['verein'];
        mt_srand(crc32($name));
        $flip = mt_rand(0, 1);

        $img = imagecreatetruecolor($width, $height);
        // Diagonaler Verlauf
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x += 4) {
                $t = (($flip ? $width - $x : $x) / $width + $y / $height) / 2;
                $color = imagecolorallocate(
                    $img,
                    (int) ($a[0] + ($b[0] - $a[0]) * $t),
                    (int) ($a[1] + ($b[1] - $a[1]) * $t),
                    (int) ($a[2] + ($b[2] - $a[2]) * $t)
                );
                imagefilledrectangle($img, $x, $y, $x + 3, $y, $color);
            }
        }
        // Weiche Lichtpunkte
        imagealphablending($img, true);
        for ($i = 0; $i < 7; $i++) {
            $cx = mt_rand(0, $width);
            $cy = mt_rand(0, $height);
            $r = mt_rand((int) ($width * 0.08), (int) ($width * 0.35));
            for ($s = $r; $s > 0; $s -= max(2, (int) ($r / 30))) {
                $alpha = (int) (127 - 6 * (1 - $s / $r));
                imagefilledellipse($img, $cx, $cy, $s * 2, $s * 2, imagecolorallocatealpha($img, $light[0], $light[1], $light[2], $alpha));
            }
        }
        mt_srand();

        ob_start();
        imagejpeg($img, null, 82);
        $data = (string) ob_get_clean();
        imagedestroy($img);

        $image = Image::create();
        $image->setFromString($data, "$folder/$name.jpg");
        $image->Title = 'Platzhalterbild';
        $image->write();
        $image->publishSingle();
        return $image;
    }
}
