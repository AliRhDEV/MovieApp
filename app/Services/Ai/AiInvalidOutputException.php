<?php

namespace App\Services\Ai;

use RuntimeException;

/** The model answered twice with something that is not the JSON we asked for (FR-2). */
class AiInvalidOutputException extends RuntimeException {}
