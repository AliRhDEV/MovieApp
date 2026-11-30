<?php

namespace App\Services\Ai;

use RuntimeException;

/** A daily limit (per member or for the whole app) is reached (FR-8). */
class AiLimitException extends RuntimeException {}
