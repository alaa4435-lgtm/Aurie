<?php

namespace App\Http\Requests;

/**
 * Code to check live in the workspace. Same rules as autosave; nothing is stored.
 */
class VerifyStageCodeRequest extends SaveStageCodeRequest {}
