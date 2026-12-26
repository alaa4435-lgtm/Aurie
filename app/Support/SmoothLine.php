<?php

namespace App\Support;

/**
 * Places values in a chart. The overview's bars use y() only: they show each day's real number, with no curve between days.
 *
 * path() is the SVG path of a smooth line chart, drawn in a 100 × 100 box (the SVG stretches it to the chart's size).
 * Monotone cubic curves: the line passes through every value and never dips below or rises above its neighbours,
 * so an empty day stays exactly on the zero line.
 */
class SmoothLine
{
    /**
     * Where the value at $index sits, in percent of the width.
     */
    public static function x(int $index, int $count): float
    {
        return $count > 1 ? round($index / ($count - 1) * 100, 3) : 0.0;
    }

    /**
     * How far below the top a value sits, in percent of the height.
     */
    public static function y(int $value, int $max): float
    {
        return round(100 - $value / max(1, $max) * 100, 3);
    }

    /**
     * @param  list<int>  $values
     */
    public static function path(array $values, int $max): string
    {
        $count = count($values);

        if ($count === 0) {
            return '';
        }

        $points = array_map(fn (int $value): float => self::y($value, $max), $values);
        $path = 'M0 '.$points[0];

        if ($count === 1) {
            return $path.' L100 '.$points[0];
        }

        $slopes = self::slopes($points);
        $third = 100 / ($count - 1) / 3;

        for ($index = 1; $index < $count; $index++) {
            $x = self::x($index, $count);
            $path .= sprintf(
                ' C%s %s %s %s %s %s',
                round(self::x($index - 1, $count) + $third, 3),
                round($points[$index - 1] + $slopes[$index - 1] / 3, 3),
                round($x - $third, 3),
                round($points[$index] - $slopes[$index] / 3, 3),
                $x,
                $points[$index],
            );
        }

        return $path;
    }

    /**
     * The curve's slope at each point, per step: flat at peaks, valleys and level stretches.
     *
     * @param  list<float>  $points
     * @return list<float>
     */
    private static function slopes(array $points): array
    {
        $last = count($points) - 1;
        $steps = [];

        for ($index = 0; $index < $last; $index++) {
            $steps[] = $points[$index + 1] - $points[$index];
        }

        $slopes = [$steps[0]];

        for ($index = 1; $index < $last; $index++) {
            [$before, $after] = [$steps[$index - 1], $steps[$index]];
            $slopes[] = $before * $after <= 0 ? 0.0 : 2 * $before * $after / ($before + $after);
        }

        $slopes[] = $steps[$last - 1];

        return $slopes;
    }
}
