<?php
if (!defined('ABSPATH')) {
    exit;
}

// Keep the strict editorial checks. AI Wire also requires Auto-publish.
add_filter('tr_ai_wire_require_editor', '__return_true');
add_filter('tr_ai_wire_agent_publishing', '__return_true');

// Use the main queried object even while rendering a related post or sidebar.
function technorapper_block_agent_ads($blocked = false)
{
    return $blocked || (is_singular() && get_post_meta(get_queried_object_id(), '_tr_wire_agent_published', true));
}
add_filter('googlesitekit_adsense_tag_blocked', 'technorapper_block_agent_ads');
