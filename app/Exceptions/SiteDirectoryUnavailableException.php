<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A site's client accounts or call types could not be read (replication or OA database unreachable).
 */
final class SiteDirectoryUnavailableException extends RuntimeException {}
