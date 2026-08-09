# Changelog

All notable changes to this project are documented in this file.

## [Unreleased]

## [1.0.1] - 2026-08-09

### Added

- Back-office warning on Dashboard and Modules pages when the image `.htaccess` policy is missing or changed, with a CSRF-protected repair action.
- Responsive styling that keeps the repair action aligned to the right of the back-office warning.

### Fixed

- Removed the dynamic cookie property and corrected validator coding-standard findings.

## [1.0.0] - 2026-08-09

### Added

- Initial PrestaShop 1.7 to 9 module that safely manages the image `.htaccess` policy for Plesk and Fail2Ban compatibility.
