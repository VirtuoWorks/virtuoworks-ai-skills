--TEST--
The installed entry point describes its input.
--ARGS--
--help
--FILE--
<?php
require __DIR__ . '/../../skills/brand-identity/scripts/brand.php';
--EXPECTF--
Usage: php brand.php init|round|questions|board|participant|blind|reveal|fit|check|drop|select|export|status|scores|sizes
Run in a private project folder. Supply one JSON object on stdin except for status, scores and help.
