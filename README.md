# Plesk Image .htaccess Fix

Plesk Image .htaccess Fix is a Tecnoacquisti.com® module for PrestaShop 1.7, 8, and 9.

It replaces only `<PrestaShop root>/img/.htaccess` with an Apache 2.2 and 2.4 compatible policy that disables PHP execution, allows static image assets, disables directory listings, and uses `Require all granted` on Apache 2.4 to avoid `AH01630` entries that Plesk Fail2Ban can treat as failed requests.

## Installation

1. Install the module from the PrestaShop back office.
2. Confirm that the module has permission to write `<PrestaShop root>/img/.htaccess`.
3. Open the module configuration page and confirm that the managed policy is active.

The module saves the original file before its first change. It writes no server-wide Apache or Fail2Ban configuration.

## Safety behaviour

- The module modifies only `/img/.htaccess`.
- A backup of the original file is stored in PrestaShop configuration until it is restored or the module is uninstalled.
- If another process changes `/img/.htaccess`, this module stops and does not overwrite it.
- The **Restore original file** action and uninstall restore the original content only when the current file still matches the policy managed by this module.
- When the policy is missing or changed, a warning is shown only on the back-office Dashboard and Modules pages. Its **Repair file** button is aligned to the right and uses a protected back-office request to reapply the managed policy.

## Compatibility

The module uses the legacy PrestaShop module APIs, so it is compatible with PrestaShop 1.7 through 9. Apache must allow `.htaccess` overrides for the image directory for the policy to have an effect.

## Support

For support, contact [helpdesk@tecnoacquisti.com](mailto:helpdesk@tecnoacquisti.com).
