<?php

namespace App\Services\Ai\Tools;

use RuntimeException;

/** A friendly, translated reason why an action cannot be proposed or done. Shown to the member as is. */
class ToolRejectedException extends RuntimeException {}
