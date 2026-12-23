<?php

namespace App\Support;

/**
 * Turns bare picture names in a learner's code into the pictures' addresses: src="sunset.jpg",
 * srcset="sunset.jpg 2x", poster="sunset.jpg" and url("sunset.jpg") in CSS or a style attribute.
 * Only names in the map change (the learner's own pictures and the starter pictures); every other
 * address stays as it was. The same rules run in public/js/workspace/pictures-rewrite.js for the live preview.
 */
final class PictureRewriter
{
    /**
     * @param  array<string, string>  $map  name => address
     */
    public static function rewrite(string $code, array $map): string
    {
        if ($map === [] || $code === '') {
            return $code;
        }

        $resolve = fn (string $value): ?string => $map[preg_replace('#^\./#', '', trim($value))] ?? null;

        // url(name), url('name'), url("name")
        $code = (string) preg_replace_callback('/url\(\s*([\'"]?)([^\'")\s]+)\1\s*\)/i', function (array $match) use ($resolve): string {
            $address = $resolve($match[2]);

            return $address === null ? $match[0] : 'url("'.$address.'")';
        }, $code);

        // src="name", poster="name" (quoted or not)
        $code = (string) preg_replace_callback('/(\b(?:src|poster)\s*=\s*)(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', function (array $match) use ($resolve): string {
            $value = $match[2] !== '' ? $match[2] : (($match[3] ?? '') !== '' ? $match[3] : ($match[4] ?? ''));
            $address = $resolve($value);

            return $address === null ? $match[0] : $match[1].'"'.$address.'"';
        }, $code);

        // srcset="name 1x, other.jpg 2x"
        return (string) preg_replace_callback('/(\bsrcset\s*=\s*)(["\'])(.*?)\2/is', function (array $match) use ($resolve): string {
            $candidates = array_map(function (string $candidate) use ($resolve): string {
                $parts = preg_split('/\s+/', trim($candidate), 2) ?: [''];
                $address = $resolve($parts[0]);

                return $address === null ? $candidate : ' '.$address.(isset($parts[1]) ? ' '.$parts[1] : '');
            }, explode(',', $match[3]));

            return $match[1].$match[2].trim(implode(',', $candidates)).$match[2];
        }, $code);
    }
}
