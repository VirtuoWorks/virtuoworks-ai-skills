<?php

/**
 * @file
 * Runs the brand review command in a private project directory.
 */

declare(strict_types=1);

use BrandIdentity\Command;

require_once __DIR__ . '/Command.php';

exit(Command::run($argv, STDIN, STDOUT, STDERR));
