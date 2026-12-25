# Hide & Catch Email Pro

**Contributors:** thefrosty  
**Requires at least:** 6.7  
**Tested up to:** 7.2  
**Requires PHP:** 8.4  
**Requires Plugins:** [Hide & Catch Email](https://wordpress.org/plugins/hide-and-catch-email/) 1.0.0 or newer  
**Version:** 2.0.1  
**License:** [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)  

Hide a post's content, or any part of it, behind an email-capture form, with email verification and a submissions log.

## Description

Replace the content of any public post type with a short form. Visitors who are not logged in (or who don't have the role you choose, per post) fill in their name, email and a comment, then confirm their address with an emailed key to reveal the content.

Pro is an add-on for the free [Hide & Catch Email](https://wordpress.org/plugins/hide-and-catch-email/) plugin, which must be installed and active. It adds:

- **Hide part of a post:** use the **Hidden Content (Email Gate)** block around any blocks. Change the text above the form in the block's sidebar settings. The block can be used once per post: one submission unlocks everything hidden on the post, so to hide several sections, put them in one block or hide the whole post.
- **Email verification:** visitors receive a key by email (and, optionally, a one-click link) before the content unlocks. Keys are case-insensitive and allow 5 attempts.
- **Submissions log:** every request is listed on the post's edit screen, with verified/pending status and bulk delete.
- **Submissions column:** a count bubble on the posts list (like the Comments column) shows verified submissions, with pending ones in red. Click it to jump to the log.
- **Author notifications:** submission emails go to the post author.
- **Returning visitors:** posts stay unlocked for a year and greet visitors with "Welcome back".

Provided by the free plugin:

- **Skip the form for your team:** choose which role and above always sees the content.
- **Fast and light:** a small, dependency-free script submits the form without a page reload. The form still works with JavaScript turned off.
- **Spam protection:** a hidden honeypot field plus per-visitor rate limiting.
- **Theme friendly:** override the form templates by copying them to `your-theme/hide-and-catch-email/`: `form-details.php` (from the free plugin) or `form-verify.php` (from Pro).

### For developers

Pro hooks into the free plugin's `hace_loaded` action and extends it through these filters and actions. The free plugin provides the rest.

- `hace_is_unlocked( $post_id )` checks access.
- Filters include `hace_notification_recipient`, `hace_cookie_lifetime`, `hace_rate_limit`, `hace_require_message`, `hace_allow_send_copy`, `hace_capability_options`, `hace_settings_fields`, `hace_pro_require_verification` and `hace_email_verification_content` (placeholders: `###USER###`, `###TITLE###`, `###KEY###`, `###LINK###`, `###EMAIL###`, `###SITENAME###`, `###SITEURL###`).
- The action `hace_meta_box_after_fields` lets you add content to the settings box.
- The JavaScript dispatches a `hace:unlocked` event on `document` after content is revealed.

### Page caching

Visitors who unlock a post receive a `hace_unlocked_{post ID}` cookie, and visitors waiting to verify receive `hace_pending_{post ID}`. If your page cache serves the same HTML to everyone, configure it to bypass the cache when a cookie starting with `hace_` is present.

## Installation

1. Install and activate the free [Hide & Catch Email](https://wordpress.org/plugins/hide-and-catch-email/) plugin.
2. Download `hide-and-catch-email-pro.zip` from the [latest release](https://github.com/Frosty-Media/hide-and-catch-email-pro/releases/latest), then upload it under **Plugins → Add New → Upload Plugin** and activate it.
3. Go to **Settings → Hide & Catch Email Pro**, enter your license key from [Frosty Media](https://frosty.media/) and click **Activate License**. Pro's features stay off until the license is active.
4. Edit a post and use the Hide & Catch Email box, or add the Hidden Content (Email Gate) block.

Installing from a clone of this repository? Run `composer install --no-dev` in the plugin folder first, so its dependencies (`vendor/`) are in place.

### Updates

Installs from the release zip are updated from this repository's GitHub releases: WordPress shows new versions on the Plugins screen like any other update. Installs with Composer (`composer require frosty-media/hide-and-catch-email-pro`) don't bundle `vendor/`, so WordPress update checks and auto-updates are turned off for them and Composer handles updates.

## Frequently Asked Questions

### Where can I view submissions?

In the **Hide & Catch Email Submissions** box on each post's edit screen. The posts list also shows a count for each post.

### Can I skip email verification?

Yes: `add_filter( 'hace_pro_require_verification', '__return_false' );`

### Does it work with the block editor?

Yes. The settings box appears in the editor sidebar and the Hidden Content (Email Gate) block is in the Widgets category.

### How long does a post stay unlocked?

One year by default. Change it with the `hace_cookie_lifetime` filter.

## Development

```sh
composer install
composer tests      # php -l on every file, then PHPCS on the files you changed
composer phpcs:fix  # fix what PHPCBF can
vendor/bin/plugin-zip.sh  # builds build/hide-and-catch-email-pro.zip from the last commit
```

PHPCS uses `phpcs-ruleset.xml`, which applies the shared [`TheFrostyCodingStandard`](https://github.com/thefrosty/coding-standard) (PSR-12, WordPress-Docs, Slevomat and PHPCompatibility) for PHP 8.4+. CI runs it on the changed files of every pull request, on PHP 8.4 and 8.5, and builds the plugin zip. Merging a `release/<version>` branch publishes that version's GitHub release with the zip, and updates the store. Its version has to be the one in the plugin's header.

### What happens without a license?

Until a valid license is activated (or after it expires or is deactivated), Pro's features are off and admins see a notice linking to the License settings. Posts that already use the Hidden Content (Email Gate) block stay hidden behind the free plugin's form, but the block can't be added to new content. The license is checked against the store weekly.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).
