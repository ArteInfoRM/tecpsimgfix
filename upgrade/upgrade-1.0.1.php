<?php
/**
 * Copyright since 2026 Tecnoacquisti.com
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Registers the hooks needed for the back-office image policy warning.
 *
 * @param Tecpsimgfix $module Module being upgraded
 *
 * @return bool Whether the upgrade completed successfully
 */
function upgrade_module_1_0_1($module)
{
    return $module->registerHook('actionAdminControllerInitBefore')
        && $module->registerHook('displayBackOfficeHeader');
}
