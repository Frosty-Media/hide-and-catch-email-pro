<?php
/**
 * Server render for the hace/gate block.
 * @var array<string, mixed> $attributes Block attributes.
 * @var string $content Rendered inner blocks.
 * @var WP_Block $block Block instance.
 */

declare(strict_types=1);

use HideAndCatchEmail\Plugin as Core;

defined('ABSPATH') || exit;

$hace_post_id = (int)($block->context['postId'] ?? get_the_ID());

if ($hace_post_id <= 0) {
    echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block markup.
    return;
}

$hace_args = [
    'wrapper_attributes' => static fn(array $attrs): string => get_block_wrapper_attributes($attrs),
];

if (trim((string)($attributes['intro'] ?? '')) !== '') {
    $hace_args['intro'] = (string)$attributes['intro'];
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside Gate/templates.
echo Core::instance()->gate->render($hace_post_id, $content, 'block', $hace_args);
