<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.7: a category without its own Google category mapping inherits the one of its nearest mapped parent
 * (GoogleCategoryService::getMapping). Nothing to migrate.
 */
function upgrade_module_1_0_7(Module $module): bool
{
    return true;
}
