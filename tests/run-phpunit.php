<?php

use Composer\InstalledVersions;

require __DIR__ . '/../vendor/autoload.php';

$phpunitVersion = InstalledVersions::getVersion('phpunit/phpunit');
$configuration = version_compare($phpunitVersion, '10.0.0', '<') ? 'phpunit-9.xml.dist' : 'phpunit.xml.dist';
array_splice($argv, 1, 0, ['--configuration', $configuration]);
$_SERVER['argv'] = $argv;

require __DIR__ . '/../vendor/bin/phpunit';
