<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class Block
 * Registers the hace/gate block from block.json. The block wraps inner blocks and renders them through the free
 * plugin's Gate, like whole-post hiding. No build step is needed: the editor script uses the wp.* globals directly.
 * @package HideAndCatchEmailPro
 */
final class Block extends AbstractHookProvider
{

    public const string NAME = 'hace/gate';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('init', [$this, 'registerBlock']);
        $this->addFilter('hace_is_gated_post', [$this, 'isGated'], 10, 2);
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
