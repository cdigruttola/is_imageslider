<?php

declare(strict_types=1);

namespace Oksydan\IsImageslider\Hook;

if (!defined('_PS_VERSION_')) {
    exit;
}

abstract class AbstractHook implements HookInterface
{
    protected $module;
    protected $context;

    public function __construct(\Module $module, \Context $context)
    {
        $this->module = $module;
        $this->context = $context;
    }
}
