<?php

namespace App\Support;

/**
 * The picture names the guide's picture lessons write (src="starter-portrait.jpg", url("starter-sunset.jpg")) and the drawn pictures the
 * lesson results show for them. In the workspace the learner writes the name of a picture from My pictures instead.
 */
final class GuideExamplePictures
{
    /** @var array<string, string> name => path under public/ */
    public const PICTURES = [
        'starter-sunset.jpg' => 'images/guide/hero.svg',
        'starter-portrait.jpg' => 'learn-assets/portrait.svg',
        'starter-desk.jpg' => 'learn-assets/laptop.svg',
        'starter-city.jpg' => 'learn-assets/notebook.svg',
        'starter-food.jpg' => 'learn-assets/camera.svg',
        'starter-plants.jpg' => 'learn-assets/plant.svg',
        'starter-phone.jpg' => 'learn-assets/notebook.svg',
        'starter-team.jpg' => 'learn-assets/plant.svg',
    ];

    /**
     * name => address, for App\Support\PictureRewriter.
     *
     * @return array<string, string>
     */
    public static function map(): array
    {
        return array_map(fn (string $path): string => asset($path), self::PICTURES);
    }
}
