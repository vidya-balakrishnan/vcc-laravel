<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A site's call databases could not be read (replication or OpenAnswer server unreachable or misconfigured).
 */
final class CallLogUnavailableException extends RuntimeException {}
