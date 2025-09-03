<?php

declare(strict_types=1);

namespace Oksydan\IsImageslider\Installer;

if (!defined('_PS_VERSION_')) {
    exit;
}

interface ActionDatabaseInterface
{
    public function execute();

    public function buildQuery();

    public function setData(array $data);
}
