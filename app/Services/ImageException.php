<?php

declare(strict_types=1);

namespace App\Services;

/** A user-facing image problem (wrong type, too small…). The message is shown as-is in the admin. */
final class ImageException extends \RuntimeException
{
}
