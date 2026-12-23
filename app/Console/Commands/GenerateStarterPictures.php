<?php

namespace App\Console\Commands;

use App\Services\PictureService;
use Illuminate\Console\Command;

/**
 * Draws the starter pictures (soft abstract gradients in the Violet Dusk palette) into public/images/starter.
 * Made here, so no photo with a licence is copied. Run once; the files are committed.
 */
class GenerateStarterPictures extends Command
{
    protected $signature = 'pictures:starters {--force : Draw them again even if they exist}';

    protected $description = 'Draw the starter pictures every learner can use';

    private const WIDTH = 1600;

    private const HEIGHT = 900;

    /**
     * name => [from colour, to colour, angle in degrees, soft circles]
     *
     * @var array<string, array{0: string, 1: string, 2: int, 3: list<array{0: float, 1: float, 2: float, 3: string}>}>
     */
    private const PICTURES = [
        'starter-dusk' => ['#502D55', '#935073', 120, [[0.8, 0.2, 0.35, '#F6DBC0']]],
        'starter-peach' => ['#F6DBC0', '#F8F4E9', 90, [[0.15, 0.8, 0.4, '#935073']]],
        'starter-night' => ['#2A1630', '#502D55', 160, [[0.75, 0.7, 0.3, '#935073']]],
        'starter-rose' => ['#935073', '#F6DBC0', 45, []],
        'starter-ink' => ['#2B1730', '#935073', 200, [[0.25, 0.3, 0.45, '#502D55']]],
        'starter-ivory' => ['#F8F4E9', '#ECE4DC', 135, [[0.7, 0.35, 0.3, '#F6DBC0'], [0.3, 0.75, 0.25, '#E5CFE0']]],
    ];

    public function handle(): int
    {
        $folder = public_path(PictureService::STARTER_FOLDER);
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        foreach (self::PICTURES as $name => [$from, $to, $angle, $circles]) {
            $file = "{$folder}/{$name}.jpg";
            if (is_file($file) && ! $this->option('force')) {
                $this->line("Kept {$name}.jpg");

                continue;
            }

            imagejpeg($this->draw($from, $to, $angle, $circles), $file, 85);
            $this->info("Drew {$name}.jpg");
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array{0: float, 1: float, 2: float, 3: string}>  $circles
     */
    private function draw(string $from, string $to, int $angle, array $circles): \GdImage
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        [$fromRgb, $toRgb] = [$this->rgb($from), $this->rgb($to)];
        $radians = deg2rad($angle);
        [$dx, $dy] = [cos($radians), sin($radians)];
        $length = abs($dx) * self::WIDTH + abs($dy) * self::HEIGHT;

        // Linear gradient, one pixel at a time, with soft glows mixed in
        for ($y = 0; $y < self::HEIGHT; $y++) {
            for ($x = 0; $x < self::WIDTH; $x++) {
                $t = (($x - self::WIDTH / 2) * $dx + ($y - self::HEIGHT / 2) * $dy) / $length + 0.5;
                $colour = $this->mix($fromRgb, $toRgb, max(0, min(1, $t)));

                foreach ($circles as [$cx, $cy, $radius, $glow]) {
                    $distance = hypot($x / self::WIDTH - $cx, ($y / self::HEIGHT - $cy) * self::HEIGHT / self::WIDTH);
                    $strength = max(0, 1 - $distance / $radius) ** 2 * 0.55;
                    $colour = $this->mix($colour, $this->rgb($glow), $strength);
                }

                imagesetpixel($image, $x, $y, imagecolorallocate($image, ...array_map('intval', $colour)));
            }
        }

        return $image;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function rgb(string $hex): array
    {
        return array_map(fn (string $pair): float => (float) hexdec($pair), str_split(ltrim($hex, '#'), 2));
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $a
     * @param  array{0: float, 1: float, 2: float}  $b
     * @return array{0: float, 1: float, 2: float}
     */
    private function mix(array $a, array $b, float $t): array
    {
        return [$a[0] + ($b[0] - $a[0]) * $t, $a[1] + ($b[1] - $a[1]) * $t, $a[2] + ($b[2] - $a[2]) * $t];
    }
}
