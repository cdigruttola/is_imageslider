<?php

declare(strict_types=1);

namespace Oksydan\IsImageslider\Hook;

if (!defined('_PS_VERSION_')) {
    exit;
}

interface HookInterface
{
    public function execute(array $params);
}
