<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Active Directory could not be asked at all (not configured, ext-ldap missing, server unreachable).
 * Distinct from "wrong password" so users are not told their credentials are bad.
 */
final class DirectoryUnavailableException extends RuntimeException {}
