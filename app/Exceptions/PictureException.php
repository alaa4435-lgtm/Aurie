<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A picture that cannot be added. The message is already in the learner's language (lang/{en,ar}/pictures.php).
 */
class PictureException extends RuntimeException
{
    /**
     * @param  array<string, string|int>  $replace
     */
    public static function because(string $key, array $replace = [], int $status = 422): self
    {
        return new self(__('pictures.errors.'.$key, $replace), $status);
    }
}
