<?php

declare(strict_types=1);

// This file is the stable-default alias for the current active TYPO3 target.
// To target a specific TYPO3 version, set tools.fractor.level or pass --config to qt lint:fractor.
return require __DIR__ . '/fractor-typo3-14.php';
