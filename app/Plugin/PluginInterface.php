<?php

declare(strict_types=1);

namespace Fortress\Plugin;

interface PluginInterface
{
    public function register(PluginApi $api): void;
}
