--TEST--
The PHP entry point prints usage and help.
--ARGS--
--help
--FILE--
<?php
require __DIR__ . '/../../skills/ux-writing/scripts/copy-check.php';
--EXPECTF--
Usage: php copy-check.php [--lang=en|fr] [--register=tu|vous] [--format=text|json] [--fix] <path>...

Check the typography and wording of user-facing strings.%A
