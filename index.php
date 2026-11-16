<?php

declare(strict_types=1);

/**
 * Fortress CMS front controller.
 *
 * When the CMS is not installed yet this redirects to install.php, which
 * launches automatically on first deployment.
 */

require __DIR__ . '/app/bootstrap.php';

\Fortress\Core\App::run();
