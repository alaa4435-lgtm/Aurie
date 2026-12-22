<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * The provider gave no usable answer (timeout, HTTP error, blocked or empty). Its message never holds the key.
 */
class AiProviderException extends RuntimeException {}
