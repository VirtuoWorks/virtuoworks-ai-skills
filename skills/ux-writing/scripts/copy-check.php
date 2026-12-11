<?php

/**
 * @file
 * Runs the interface copy checker from the command line.
 */

declare(strict_types=1);

use UxWritingSkill\CheckCommand;

require_once __DIR__ . '/CheckCommand.php';

exit((new CheckCommand())->run($argv, STDOUT, STDERR));
