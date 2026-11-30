<?php

namespace App\Services\Ai;

use RuntimeException;

/** The AI features are switched off (no API key) or the provider failed. */
class AiUnavailableException extends RuntimeException {}
