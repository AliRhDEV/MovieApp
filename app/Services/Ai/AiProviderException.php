<?php

namespace App\Services\Ai;

use RuntimeException;

/** The provider is down, timed out or refused the request. */
class AiProviderException extends RuntimeException {}
