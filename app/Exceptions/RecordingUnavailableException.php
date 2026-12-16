<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A recording could not be fetched from any of the site's recording servers.
 */
final class RecordingUnavailableException extends RuntimeException {}
