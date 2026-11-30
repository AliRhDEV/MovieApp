<?php

namespace App\Services;

use RuntimeException;

/** The answer for «Show me something else» expired or belongs to someone else (S4-21). */
class AssistantAnswerExpiredException extends RuntimeException {}
