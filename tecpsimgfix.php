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
 * @version   1.0.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Applies a Plesk and Fail2Ban-compatible access policy to the image directory.
 */
class Tecpsimgfix extends Module
{
    const BACKUP_EXISTS_CONFIGURATION = 'TECPSIMGFIX_BACKUP_EXISTS';
    const BACKUP_CONTENT_CONFIGURATION = 'TECPSIMGFIX_BACKUP_CONTENT';
    const BACKUP_CREATED_CONFIGURATION = 'TECPSIMGFIX_BACKUP_CREATED';

    /**
     * Initializes module metadata.
     */
    public function __construct()
    {
        $this->name = 'tecpsimgfix';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Tecnoacquisti.com';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = $this->l('Plesk Image .htaccess Fix');
        $this->description = $this->l('Applies a Plesk and Fail2Ban-compatible Apache access policy to the image directory.');
        $this->confirmUninstall = $this->l('Uninstalling restores the original image .htaccess only when it has not been changed outside this module. Continue?');
    }

    /**
     * Installs the module and applies the managed image policy.
     *
     * @return bool Whether the installation completed successfully
     */
    public function install()
    {
        return parent::install() && $this->applyFix();
    }

    /**
     * Restores the original image policy before removing the module.
     *
     * @return bool Whether the uninstallation completed successfully
     */
    public function uninstall()
    {
        if (!$this->restoreOriginal()) {
            return false;
        }

        $this->deleteBackup();

        return parent::uninstall();
    }

    /**
     * Renders the back-office status and maintenance actions.
     *
     * @return string Configuration page HTML
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitTecPsImgFixApply')) {
            if ($this->applyFix()) {
                $output .= $this->displayConfirmation($this->l('The image .htaccess policy has been applied.'));
            } else {
                $output .= $this->displayError($this->getLastError());
            }
        }

        if (Tools::isSubmit('submitTecPsImgFixRestore')) {
            if ($this->restoreOriginal()) {
                $this->deleteBackup();
                $output .= $this->displayConfirmation($this->l('The original image .htaccess has been restored.'));
            } else {
                $output .= $this->displayError($this->getLastError());
            }
        }

        return $output . $this->renderForm();
    }

    /**
     * Applies the managed policy after preserving the original file once.
     *
     * @return bool Whether the policy was safely written
     */
    private function applyFix()
    {
        $path = $this->getImageHtaccessPath();
        $currentContent = $this->readFile($path);

        if ($currentContent === false && file_exists($path)) {
            return $this->setLastError($this->l('The existing image .htaccess could not be read.'));
        }

        if ($this->hasBackup() && $currentContent !== $this->getManagedContent()) {
            return $this->setLastError($this->l('The image .htaccess was changed outside this module. Restore or review that change before applying the policy again.'));
        }

        if (!$this->hasBackup() && !$this->saveBackup($currentContent)) {
            return false;
        }

        if (!$this->writeFileAtomically($path, $this->getManagedContent())) {
            return $this->setLastError($this->l('The image .htaccess could not be written. Check file permissions.'));
        }

        return true;
    }

    /**
     * Restores the content saved before the first successful application.
     *
     * @return bool Whether the original file was safely restored
     */
    private function restoreOriginal()
    {
        if (!$this->hasBackup()) {
            return true;
        }

        $path = $this->getImageHtaccessPath();
        $currentContent = $this->readFile($path);
        if ($currentContent !== $this->getManagedContent()) {
            return $this->setLastError($this->l('The image .htaccess was changed outside this module, so it was not overwritten.'));
        }

        $originalContent = base64_decode((string) Configuration::get(self::BACKUP_CONTENT_CONFIGURATION), true);
        if ($originalContent === false) {
            return $this->setLastError($this->l('The saved image .htaccess backup is invalid.'));
        }

        if (!(bool) Configuration::get(self::BACKUP_EXISTS_CONFIGURATION)) {
            if (!@unlink($path) && file_exists($path)) {
                return $this->setLastError($this->l('The managed image .htaccess could not be removed. Check file permissions.'));
            }

            return true;
        }

        if (!$this->writeFileAtomically($path, $originalContent)) {
            return $this->setLastError($this->l('The original image .htaccess could not be restored. Check file permissions.'));
        }

        return true;
    }

    /**
     * Builds the legacy configuration form supported by all target versions.
     *
     * @return string Form HTML
     */
    private function renderForm()
    {
        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name
            . '&tab_module=' . $this->tab
            . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->tpl_vars = [
            'fields_value' => [],
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm([
            [
                'form' => [
                    'legend' => [
                        'title' => $this->l('Image .htaccess status'),
                        'icon' => 'icon-shield',
                    ],
                    'description' => $this->getStatusMessage(),
                    'buttons' => [
                        [
                            'title' => $this->l('Restore original file'),
                            'name' => 'submitTecPsImgFixRestore',
                            'type' => 'submit',
                            'class' => 'btn btn-default pull-left',
                            'icon' => 'process-icon-undo',
                        ],
                    ],
                    'submit' => [
                        'title' => $this->l('Apply managed policy'),
                        'name' => 'submitTecPsImgFixApply',
                        'class' => 'btn btn-default pull-right',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Returns the current state without exposing the backed-up file content.
     *
     * @return string Status text
     */
    private function getStatusMessage()
    {
        $content = $this->readFile($this->getImageHtaccessPath());
        if ($content === $this->getManagedContent()) {
            return $this->l('The Plesk and Fail2Ban-compatible policy is active. The original file is preserved until it is restored or the module is uninstalled.');
        }

        if ($this->hasBackup()) {
            return $this->l('A backup exists, but the image .htaccess no longer matches the policy managed by this module. It will not be overwritten automatically.');
        }

        return $this->l('No managed policy is currently active. Applying it saves the existing image .htaccess first.');
    }

    /**
     * Saves a bounded, encoded copy of the existing file in PrestaShop configuration.
     *
     * @param string|false $content Existing content, or false when the file does not exist
     *
     * @return bool Whether the backup was saved
     */
    private function saveBackup($content)
    {
        if ($content !== false && strlen($content) > 48000) {
            return $this->setLastError($this->l('The existing image .htaccess is too large to back up safely.'));
        }

        return Configuration::updateValue(self::BACKUP_EXISTS_CONFIGURATION, $content !== false ? 1 : 0)
            && Configuration::updateValue(self::BACKUP_CONTENT_CONFIGURATION, base64_encode($content === false ? '' : $content))
            && Configuration::updateValue(self::BACKUP_CREATED_CONFIGURATION, date('c'));
    }

    /**
     * Removes the backup metadata after a successful restoration.
     *
     * @return void
     */
    private function deleteBackup()
    {
        Configuration::deleteByName(self::BACKUP_EXISTS_CONFIGURATION);
        Configuration::deleteByName(self::BACKUP_CONTENT_CONFIGURATION);
        Configuration::deleteByName(self::BACKUP_CREATED_CONFIGURATION);
    }

    /**
     * Determines whether a complete backup exists.
     *
     * @return bool Whether backup metadata is present
     */
    private function hasBackup()
    {
        return Configuration::hasKey(self::BACKUP_CREATED_CONFIGURATION);
    }

    /**
     * Reads a file only when it exists and is readable.
     *
     * @param string $path Absolute file path
     *
     * @return string|false File contents, or false when absent or unreadable
     */
    private function readFile($path)
    {
        if (!file_exists($path)) {
            return false;
        }

        return @file_get_contents($path);
    }

    /**
     * Replaces a file through a temporary file in the same directory.
     *
     * @param string $path Absolute destination path
     * @param string $content Content to write
     *
     * @return bool Whether the replacement completed
     */
    private function writeFileAtomically($path, $content)
    {
        $directory = dirname($path);
        if (!is_dir($directory) || !is_writable($directory)) {
            return false;
        }

        $mode = file_exists($path) ? @fileperms($path) : false;
        $temporaryPath = tempnam($directory, '.tecpsimgfix-');
        if ($temporaryPath === false) {
            return false;
        }

        $written = @file_put_contents($temporaryPath, $content, LOCK_EX);
        if ($written === false || $written !== strlen($content)) {
            @unlink($temporaryPath);

            return false;
        }

        if ($mode !== false) {
            @chmod($temporaryPath, $mode & 0777);
        }

        if (!@rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            return false;
        }

        clearstatcache(true, $path);

        return true;
    }

    /**
     * Stores an error for the current back-office request.
     *
     * @param string $message Error message
     *
     * @return bool Always false
     */
    private function setLastError($message)
    {
        $this->context->cookie->tecpsimgfix_error = $message;

        return false;
    }

    /**
     * Retrieves and clears the last operation error.
     *
     * @return string Error message
     */
    private function getLastError()
    {
        $message = (string) $this->context->cookie->tecpsimgfix_error;
        unset($this->context->cookie->tecpsimgfix_error);

        return $message !== '' ? $message : $this->l('The requested operation could not be completed.');
    }

    /**
     * Returns the only file this module is permitted to modify.
     *
     * @return string Absolute image .htaccess path
     */
    private function getImageHtaccessPath()
    {
        return _PS_ROOT_DIR_ . '/img/.htaccess';
    }

    /**
     * Returns the exact Apache policy managed by this module.
     *
     * @return string Managed .htaccess content
     */
    private function getManagedContent()
    {
        return <<<'HTACCESS'
# ps_imgfix -- Fix AH01630 / Fail2Ban false positives
# Managed by: /opt/fail2ban-client/fix_ps_htaccess.sh
# Do not edit manually

<IfModule mod_php.c>
    php_flag engine off
</IfModule>
<IfModule mod_php7.c>
    php_flag engine off
</IfModule>
<IfModule mod_php8.c>
    php_flag engine off
</IfModule>

# Apache 2.2
<IfModule !mod_authz_core.c>
    Order deny,allow
    Deny from all
    <Files ~ "(?i)^.*\.(jpg|jpeg|gif|png|bmp|tiff|svg|webp|avif|pdf|ico)$">
        Allow from all
    </Files>
</IfModule>

# Apache 2.4 -- Require all granted prevents AH01630 for non-existent directories
<IfModule mod_authz_core.c>
    Require all granted
    <Files ~ "(?i)^.*\.(jpg|jpeg|gif|png|bmp|tiff|svg|webp|avif|pdf|ico)$">
        Require all granted
    </Files>
</IfModule>

Options -Indexes
HTACCESS;
    }
}
