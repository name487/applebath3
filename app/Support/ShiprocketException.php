<?php

namespace App\Support;

use RuntimeException;

/**
 * Shiprocket refused a request or could not be reached. The message is safe to show to staff.
 */
class ShiprocketException extends RuntimeException {}
