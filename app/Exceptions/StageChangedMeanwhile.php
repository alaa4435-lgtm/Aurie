<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The stage editor was opened before someone else saved the same stage. Nothing of the save is kept.
 */
class StageChangedMeanwhile extends RuntimeException {}
