# Changelog

All notable changes to Hide & Catch Email Pro are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [2.0.1] - 2026-12-21

### Changed

- Require `dwnload/wp-settings-api` `^4.3`.

## [2.0.0] - 2026-12-09

Rebuilt for PHP 8.4+ and WordPress 6.7+ as an add-on for the free [Hide & Catch Email](https://wordpress.org/plugins/hide-and-catch-email/) plugin.

### Added

- "Hidden Content (Email Gate)" block (`hace/gate`). Wrap any blocks to hide them behind the form. One per post, since a submission unlocks everything hidden on the post; posts with more than one get an editor notice offering to hide the whole post instead.
- Submissions count column on the posts list, styled like the Comments column.
- Optional one-click verification link in the verification email.
- "Use a different email" link on the verification step.
- Rate limiting and accessible, inline error messages.
- Overridable `form-verify.php` template (copy it to `your-theme/hide-and-catch-email/`).
- License activation (Settings → Hide & Catch Email Pro) with [EDD Software License Manager](https://github.com/dwnload/EddSoftwareLicenseManager). Pro's features need an active, valid Frosty Media license; existing Hidden Content blocks keep their content hidden without one.
- Updates from [GitHub releases](https://github.com/Frosty-Media/hide-and-catch-email-pro/releases): each release attaches `hide-and-catch-email-pro.zip`, with its dependencies bundled. Composer installs leave updates to Composer.

### Changed

- **Pro now requires the free Hide & Catch Email plugin, version 1.0.0 or newer** (`Requires Plugins: hide-and-catch-email`), and contains only the Pro features.
- Dependency-free JavaScript: jQuery, jquery.form and jquery.cookie removed. Forms submit through the REST API and still work without JavaScript.
- Verification keys are case-insensitive and allow 5 attempts per key.
- Text domain is now `hide-and-catch-email-pro`.
- Built on [wp-utilities](https://github.com/thefrosty/wp-utilities): Composer autoloading and `PluginFactory` hook providers replace the custom autoloader, and the `HACE_PRO_DIR` constant is removed.
- Existing settings and submission logs are kept. Visitors unlocked by 1.x need to verify again.

### Removed

- The "Use a third-party form" setting.

### Fixed

- Verified submissions are now actually marked as verified (1.x stored stray "active" rows instead).
- Logged-in users with the chosen capability now bypass the form (1.x only did this when `WP_LOCAL_DEV` was defined).
- Hidden content no longer leaks into auto-generated excerpts.

### Security

- Signed, HttpOnly cookies scoped to each post.
- Verification keys compared in constant time.
- All output escaped; nonce and capability checks on every admin action.

## [1.2.0] - 2015-01-05

### Changed

- Ready for Frosty.Media.

## [1.1.1] - 2014-10-20

### Changed

- Updated Extendd Settings to 1.3.0.
- Check for available updates without a license key.

### Removed

- Closing PHP tag (`?>`).

## [1.0.7] - 2013-03-29

### Changed

- Updated the EDD SL Plugin Updater class.
- Updated Extendd Settings to 1.0.15.
- Updated settings fields.

## [1.0.6] - 2013-03-06

### Added

- `version` argument to the `add_settings_section()` call.

### Changed

- Updated Extendd Settings to 1.0.11.

## [1.0.5] - 2013-03-01

### Fixed

- Typo in the license update.

## [1.0.4] - 2013-02-27

### Changed

- Updated Extendd Settings to 1.0.10.
