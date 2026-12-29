<?php
if (!defined('ABSPATH')) {
    exit;
}

// Keep the strict editorial checks. AI Wire also requires Auto-publish.
add_filter('tr_ai_wire_require_editor', '__return_true');
add_filter('tr_ai_wire_agent_publishing', '__return_true');

// Staff previews and non-production environments are not readership. Do not
// vary a shared public page by User-Agent, arbitrary query parameter or header.
function technorapper_block_internal_tracking($blocked = false)
{
    return $blocked || is_preview() || is_customize_preview()
        || (is_user_logged_in() && current_user_can('edit_posts'))
        || (function_exists('wp_get_environment_type') && wp_get_environment_type() !== 'production');
}
add_filter('googlesitekit_analytics-4_tag_blocked', 'technorapper_block_internal_tracking');
add_filter('googlesitekit_tagmanager_tag_blocked', 'technorapper_block_internal_tracking');
add_filter('googlesitekit_ads_tag_blocked', 'technorapper_block_internal_tracking');

// Prevent request-specific staff/preview HTML from being stored by an origin
// cache. A reverse proxy must already bypass authenticated/preview requests.
function technorapper_internal_tracking_nocache()
{
    if (technorapper_block_internal_tracking()) {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
    }
}
add_action('template_redirect', 'technorapper_internal_tracking_nocache', 0);

// Use the main queried object even while rendering a related post or sidebar.
function technorapper_block_agent_ads($blocked = false)
{
    return technorapper_block_internal_tracking($blocked) || is_404() || (is_singular() && get_post_meta(get_queried_object_id(), '_tr_wire_agent_published', true));
}
add_filter('googlesitekit_adsense_tag_blocked', 'technorapper_block_agent_ads');
