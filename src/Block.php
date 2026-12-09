<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class Block
 * Registers the hace/gate block from block.json. The block wraps inner blocks and renders them through the free
 * plugin's Gate, like whole-post hiding. No build step is needed: the editor script uses the wp.* globals directly.
 *
 * Without a valid license the block still renders, so content that is already gated never becomes public, but it is
 * hidden from the inserter.
 * @package HideAndCatchEmailPro
 */
final class Block extends AbstractHookProvider
{

    public const string NAME = 'hace/gate';

    /**
     * Block constructor.
     * @param bool $licensed Whether the site has a valid license.
     */
    public function __construct(private readonly bool $licensed = true)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('init', [$this, 'registerBlock']);
        $this->addFilter('hace_is_gated_post', [$this, 'isGated'], 10, 2);

        if (!$this->licensed) {
            $this->addFilter('block_type_metadata', [$this, 'hideFromInserter']);
        }
    }

    /**
     * Register the block type from `blocks/gate/block.json` and its script translations.
     */
    protected function registerBlock(): void
    {
        $type = register_block_type($this->getPlugin()->getPath('blocks/gate'));

        if (!$type || empty($type->editor_script_handles)) {
            return;
        }

        foreach ($type->editor_script_handles as $handle) {
            wp_set_script_translations($handle, 'hide-and-catch-email-pro');
        }
    }

    /**
     * Keep the block out of the inserter.
     * @param array<string, mixed> $metadata Block metadata from block.json.
     * @return array<string, mixed>
     */
    protected function hideFromInserter(array $metadata): array
    {
        if (($metadata['name'] ?? '') === self::NAME) {
            $metadata['supports']['inserter'] = false;
        }

        return $metadata;
    }

    /**
     * Posts containing the block accept submissions.
     * @param bool $gated Current state.
     * @param WP_Post $post Post.
     * @return bool
     */
    protected function isGated(bool $gated, WP_Post $post): bool
    {
        return $gated || has_block(self::NAME, $post);
    }
}
