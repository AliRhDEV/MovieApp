<?php

namespace App\Services;

use RuntimeException;

/** TMDB could not be reached while the assistant searched (S4-21). */
class AssistantSearchException extends RuntimeException {}
