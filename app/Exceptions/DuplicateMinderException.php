<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A message minder for this DID, call type and contact already exists (.NET "Minder already exists!").
 */
final class DuplicateMinderException extends RuntimeException {}
