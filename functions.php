<?php
if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/inc/ai-disclosure.php';
require_once __DIR__ . '/inc/indexing.php';
require_once __DIR__ . '/inc/youtube.php';
require_once __DIR__ . '/inc/agent-api.php';
require_once __DIR__ . '/inc/agent-readiness.php';
require_once __DIR__ . '/inc/agent-discovery.php';
require_once __DIR__ . '/inc/agent-schema.php';

function technorapper_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets'));
    add_theme_support('responsive-embeds');
    set_post_thumbnail_size(1160, 680, true);
    add_image_size('technorapper-card', 720, 450, true);
    add_image_size('technorapper-hero', 1160, 720, true);
    register_nav_menus(array(
        'primary' => 'Primary',
        'footer'  => 'Footer',
    ));
}
add_action('after_setup_theme', 'technorapper_setup');

function technorapper_widgets()
{
    $shared = array(
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    );
    register_sidebar(array_merge($shared, array(
        'name'        => 'Main Sidebar',
        'id'          => 'sidebar-1',
        'description' => 'Sidebar widgets.',
    )));
    register_sidebar(array_merge($shared, array(
        'name'        => 'Front-page Sidebar',
        'id'          => 'home-sidebar-widgets',
        'description' => 'Optional front-page widgets.',
    )));
    register_sidebar(array_merge($shared, array(
        'name'        => 'In-story advertisement',
        'id'          => 'after-content',
        'description' => 'Optional unit under the article.',
    )));
}
add_action('widgets_init', 'technorapper_widgets');

function technorapper_assets()
{
    wp_enqueue_style('technorapper', get_stylesheet_uri(), array(), '1.12.0');
    wp_enqueue_script(
        'technorapper-drawer',
        get_template_directory_uri() . '/assets/js/drawer.js',
        array(),
        '1.6.1',
        true
    );
    wp_script_add_data('technorapper-drawer', 'strategy', 'defer');
    $client = technorapper_adsense_client();
    $kit = technorapper_site_kit_adsense_settings();
    if ($client === '' || !empty($kit['useSnippet'])) {
        return;
    }
    wp_enqueue_script(
        'technorapper-adsense',
        'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode($client),
        array(),
        null,
        false
    );
}
add_action('wp_enqueue_scripts', 'technorapper_assets');

function technorapper_adsense_tag($tag, $handle)
{
    if (($handle === 'technorapper-drawer' || $handle === 'technorapper-youtube') && strpos($tag, ' defer') === false) {
        $tag = str_replace(' src', ' defer src', $tag);
    }
    if ($handle === 'technorapper-adsense') {
        $client = technorapper_adsense_client();
        if ($client === '') {
            return '';
        }
        return '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . esc_attr($client) . '" crossorigin="anonymous"></script>' . "\n";
    }
    return $tag;
}
add_filter('script_loader_tag', 'technorapper_adsense_tag', 10, 2);

function technorapper_front_page_styles()
{
    if (!is_front_page()) {
        return;
    }
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}
add_action('wp_enqueue_scripts', 'technorapper_front_page_styles', 100);

function technorapper_youtube_assets()
{
    if (!is_front_page() || !technorapper_youtube_enabled()) {
        return;
    }
    wp_enqueue_script(
        'technorapper-youtube',
        get_template_directory_uri() . '/assets/js/youtube.js',
        array(),
        '1.12.0',
        true
    );
    wp_script_add_data('technorapper-youtube', 'strategy', 'defer');
}
add_action('wp_enqueue_scripts', 'technorapper_youtube_assets');

function technorapper_desk_term($slug)
{
    $term = get_term_by('slug', $slug, 'category');
    return ($term && !is_wp_error($term)) ? $term : null;
}

function technorapper_desks()
{
    if (array_key_exists('technorapper_desks_cache', $GLOBALS)) {
        return $GLOBALS['technorapper_desks_cache'];
    }
    $custom = trim((string) get_theme_mod('desk_slugs', ''));
    if ($custom !== '') {
        $desks = array();
        foreach (explode(',', $custom) as $slug) {
            $term = technorapper_desk_term(sanitize_title(trim($slug)));
            if ($term) {
                $desks[] = array($term->slug, $term->name);
            }
        }
        if ($desks) {
            $GLOBALS['technorapper_desks_cache'] = $desks;
            return $desks;
        }
    }
    $defaults = array(
        array('apple', 'Apple'),
        array('ai', 'AI'),
        array('android', 'Android'),
        array('auto', 'Auto'),
        array('pc-hardware', 'PC and Hardware'),
        array('reviews', 'Reviews'),
        array('comics', 'Comics'),
        array('guides', 'Guides'),
        array('tech', 'News'),
    );
    $desks = array();
    foreach ($defaults as $desk) {
        if (technorapper_desk_term($desk[0])) {
            $desks[] = $desk;
        }
    }
    if ($desks) {
        $GLOBALS['technorapper_desks_cache'] = $desks;
        return $desks;
    }
    $cats = get_categories(array(
        'orderby'    => 'count',
        'order'      => 'DESC',
        'number'     => 8,
        'hide_empty' => true,
    ));
    foreach ($cats as $cat) {
        $desks[] = array($cat->slug, $cat->name);
    }
    $GLOBALS['technorapper_desks_cache'] = $desks;
    return $desks;
}

function technorapper_recent_posts($limit = 40)
{
    $limit = max(1, (int) $limit);
    if (!isset($GLOBALS['technorapper_recent_posts']) || !is_array($GLOBALS['technorapper_recent_posts'])) {
        $GLOBALS['technorapper_recent_posts'] = array();
    }
    foreach ($GLOBALS['technorapper_recent_posts'] as $cached_limit => $cached_posts) {
        if ((int) $cached_limit >= $limit) {
            return array_slice($cached_posts, 0, $limit);
        }
    }
    $posts = get_posts(array(
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'posts_per_page'         => $limit,
        'ignore_sticky_posts'    => true,
        'no_found_rows'          => true,
        'suppress_filters'       => true,
        'update_post_term_cache' => true,
        'update_post_meta_cache' => true,
    ));
    $GLOBALS['technorapper_recent_posts'][$limit] = $posts;
    return $posts;
}

function technorapper_desk_latest_titles()
{
    if (isset($GLOBALS['technorapper_desk_latest_titles']) && is_array($GLOBALS['technorapper_desk_latest_titles'])) {
        return $GLOBALS['technorapper_desk_latest_titles'];
    }
    $map = array();
    foreach (technorapper_recent_posts(40) as $post) {
        $cats = get_the_category($post->ID);
        if (!$cats) {
            continue;
        }
        foreach ($cats as $cat) {
            $id = (int) $cat->term_id;
            if (!isset($map[$id])) {
                $map[$id] = $post;
            }
        }
    }
    $GLOBALS['technorapper_desk_latest_titles'] = $map;
    return $map;
}

function technorapper_card_text($post, $words = 20)
{
    $raw = (isset($post->post_excerpt) && $post->post_excerpt !== '') ? $post->post_excerpt : (isset($post->post_content) ? $post->post_content : '');
    return wp_trim_words(wp_strip_all_tags(strip_shortcodes($raw)), $words);
}

function technorapper_home_layout($posts, $desks)
{
    $by_slug = array();
    foreach ($posts as $post) {
        $cats = get_the_category($post->ID);
        if (!$cats) {
            continue;
        }
        foreach ($cats as $cat) {
            $by_slug[$cat->slug][] = $post;
        }
    }

    $hero = $posts ? $posts[0] : null;
    $hero_id = $hero ? (int) $hero->ID : 0;
    $side = array();
    $comics_post = null;
    if (!empty($by_slug['comics'])) {
        foreach ($by_slug['comics'] as $candidate) {
            if ((int) $candidate->ID !== $hero_id) {
                $comics_post = $candidate;
                break;
            }
        }
    }
    $side_limit = $comics_post ? 2 : 3;
    foreach ($desks as $desk) {
        if (count($side) >= $side_limit) {
            break;
        }
        if ($desk[0] === 'comics' || empty($by_slug[$desk[0]])) {
            continue;
        }
        foreach ($by_slug[$desk[0]] as $candidate) {
            $candidate_id = (int) $candidate->ID;
            if ($candidate_id === $hero_id) {
                continue;
            }
            $already = false;
            foreach ($side as $picked) {
                if ((int) $picked->ID === $candidate_id) {
                    $already = true;
                    break;
                }
            }
            if ($already) {
                continue;
            }
            $side[] = $candidate;
            break;
        }
    }
    if ($comics_post) {
        $side[] = $comics_post;
    }

    $used = array();
    if ($hero) {
        $used[(int) $hero->ID] = true;
    }
    foreach ($side as $post) {
        $used[(int) $post->ID] = true;
    }

    $latest = array();
    foreach ($posts as $post) {
        $id = (int) $post->ID;
        if (isset($used[$id])) {
            continue;
        }
        $latest[] = $post;
        $used[$id] = true;
        if (count($latest) >= 8) {
            break;
        }
    }

    $sections = array();
    foreach ($desks as $desk) {
        $picked = array();
        if (!empty($by_slug[$desk[0]])) {
            foreach ($by_slug[$desk[0]] as $post) {
                $id = (int) $post->ID;
                if (isset($used[$id])) {
                    continue;
                }
                $picked[] = $post;
                $used[$id] = true;
                if (count($picked) >= 4) {
                    break;
                }
            }
        }
        $sections[] = array($desk[0], $picked);
    }

    return array(
        'hero'     => $hero,
        'side'     => $side,
        'latest'   => $latest,
        'sections' => $sections,
    );
}

function technorapper_skip_category_count($query)
{
    if (is_admin() || !$query->is_main_query() || !$query->is_category()) {
        return;
    }
    $query->set('no_found_rows', true);
}
add_action('pre_get_posts', 'technorapper_skip_category_count');

function technorapper_category_count_from_term($posts, $query)
{
    if (is_admin() || !$query->is_main_query() || !$query->is_category() || !$query->get('no_found_rows')) {
        return $posts;
    }
    $term = $query->get_queried_object();
    $count = ($term && isset($term->count)) ? (int) $term->count : count($posts);
    $per = (int) $query->get('posts_per_page');
    if ($per < 1) {
        $per = (int) get_option('posts_per_page');
    }
    if ($per < 1) {
        $per = 10;
    }
    $query->found_posts = $count;
    $query->max_num_pages = (int) ceil($count / $per);
    return $posts;
}
add_filter('the_posts', 'technorapper_category_count_from_term', 10, 2);

function technorapper_desk_menu_item($term, $label)
{
    $current = is_category($term->term_id);
    $item = new stdClass();
    $item->ID = -1 * (int) $term->term_id;
    $item->db_id = $item->ID;
    $item->menu_item_parent = 0;
    $item->object_id = (int) $term->term_id;
    $item->object = 'category';
    $item->type = 'taxonomy';
    $item->type_label = 'Category';
    $item->title = $label;
    $item->url = get_category_link($term);
    $item->target = '';
    $item->attr_title = '';
    $item->description = '';
    $item->xfn = '';
    $item->classes = array('menu-item', 'menu-item-type-taxonomy', 'menu-item-object-category');
    $item->current = $current;
    $item->current_item_ancestor = false;
    $item->current_item_parent = false;
    if ($current) {
        $item->classes[] = 'current-menu-item';
    }
    return $item;
}

function technorapper_sync_primary_menu_desks($items, $args)
{
    $location = (is_object($args) && isset($args->theme_location)) ? $args->theme_location : '';
    if ($location !== 'primary' || !is_array($items)) {
        return $items;
    }
    $desks = technorapper_desks();
    if (!$desks) {
        return $items;
    }

    $by_slug = array();
    $others = array();
    $children = array();
    foreach ($items as $item) {
        if ((int) $item->menu_item_parent !== 0) {
            $children[] = $item;
            continue;
        }
        if (isset($item->type, $item->object) && $item->type === 'taxonomy' && $item->object === 'category') {
            $term = get_term((int) $item->object_id, 'category');
            if ($term && !is_wp_error($term)) {
                $by_slug[$term->slug] = $item;
                continue;
            }
        }
        $others[] = $item;
    }

    $synced = array();
    $kept_ids = array();
    foreach ($desks as $desk) {
        $term = technorapper_desk_term($desk[0]);
        if (!$term) {
            continue;
        }
        if (isset($by_slug[$term->slug])) {
            $item = $by_slug[$term->slug];
            $item->title = $desk[1];
            $synced[] = $item;
            $kept_ids[] = (int) $item->db_id;
            continue;
        }
        $synced[] = technorapper_desk_menu_item($term, $desk[1]);
    }
    foreach ($children as $child) {
        if (in_array((int) $child->menu_item_parent, $kept_ids, true)) {
            $synced[] = $child;
        }
    }
    return array_merge($synced, $others);
}
add_filter('wp_nav_menu_objects', 'technorapper_sync_primary_menu_desks', 20, 2);

function technorapper_first_image($post = null)
{
    $post = get_post($post);
    if (!$post) {
        return '';
    }
    if (has_post_thumbnail($post)) {
        $url = get_the_post_thumbnail_url($post, 'technorapper-card');
        if ($url) {
            return $url;
        }
    }
    if (preg_match_all('/<img[^>]+src=["\']([^"\']+)/i', $post->post_content, $matches)) {
        foreach ($matches[1] as $src) {
            if (preg_match('/pixel|spacer|tracking|gravatar|emoji|1x1|data:image/i', $src)) {
                continue;
            }
            return strpos($src, '//') === 0 ? 'https:' . $src : $src;
        }
    }
    return '';
}

function technorapper_more_stories($post_id, $term_id, $limit = 4)
{
    $post_id = (int) $post_id;
    $term_id = (int) $term_id;
    if ($post_id <= 0 || $term_id <= 0) {
        return array();
    }
    $posts = array();
    try {
        foreach (technorapper_recent_posts(40) as $post) {
            if ((int) $post->ID === $post_id) {
                continue;
            }
            $cats = get_the_category($post->ID);
            if (!$cats) {
                continue;
            }
            foreach ($cats as $cat) {
                if ((int) $cat->term_id === $term_id) {
                    $posts[] = $post;
                    break;
                }
            }
            if (count($posts) >= $limit) {
                break;
            }
        }
    } catch (Throwable $e) {
        return array();
    }
    $links = array();
    foreach ($posts as $post) {
        try {
            $url = get_permalink($post);
            $title = isset($post->post_title) ? $post->post_title : '';
            if ($url && $title !== '') {
                $links[] = array(
                    'url'   => $url,
                    'title' => $title,
                );
            }
        } catch (Throwable $e) {
            continue;
        }
    }
    return $links;
}

function technorapper_img($url, $alt = '', $priority = false)
{
    if (!$url) {
        return '';
    }
    if ($alt === '') {
        $alt = get_the_title();
    }
    $html = '<img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '"';
    if (preg_match('/-(\d+)x(\d+)\.(?:jpe?g|png|gif|webp)(?:$|[?#])/i', $url, $size)) {
        $width  = (int) $size[1];
        $height = (int) $size[2];
        if ($width > 0 && $height > 0 && $width <= 4000 && $height <= 4000) {
            $html .= ' width="' . $width . '" height="' . $height . '"';
        }
    }
    if ($priority) {
        $html .= ' loading="eager" fetchpriority="high" decoding="async"';
    } else {
        $html .= ' loading="lazy" decoding="async"';
    }
    return $html . '>';
}

function technorapper_social_image()
{
    if (is_singular()) {
        $img = technorapper_first_image(get_queried_object_id());
        if ($img) {
            return $img;
        }
    }
    foreach (technorapper_recent_posts(40) as $post) {
        $img = technorapper_first_image($post);
        if ($img) {
            return $img;
        }
    }
    return '';
}

function technorapper_social_tags($tags)
{
    if (!is_array($tags)) {
        return $tags;
    }
    $img = technorapper_social_image();
    if (!$img) {
        return $tags;
    }
    $has_image = false;
    foreach ($tags as $key => $value) {
        $property = is_string($key) ? $key : '';
        if (is_array($value) && isset($value['property'])) {
            $property = (string) $value['property'];
        }
        if (in_array($property, array('og:image', 'twitter:image', 'og:image:url'), true)) {
            $has_image = true;
            break;
        }
    }
    if ($has_image) {
        return $tags;
    }
    if (array_key_exists('og:title', $tags) || array_key_exists('og:type', $tags) || array_key_exists('og:url', $tags)) {
        $tags['og:image'] = $img;
        $tags['og:image:secure_url'] = $img;
        $tags['og:image:alt'] = wp_strip_all_tags(wp_get_document_title());
    } elseif (array_key_exists('twitter:card', $tags) || array_key_exists('twitter:title', $tags)) {
        $tags['twitter:image'] = $img;
        $tags['twitter:card'] = 'summary_large_image';
    } else {
        $tags['og:image'] = $img;
        $tags['twitter:image'] = $img;
    }
    return $tags;
}
add_filter('aioseo_facebook_tags', 'technorapper_social_tags');
add_filter('aioseo_twitter_tags', 'technorapper_social_tags');
add_filter('wp_robots', 'technorapper_404_robots');

function technorapper_og_fallback()
{
    if (defined('AIOSEO_VERSION') || !technorapper_should_emit_og_fallback()) {
        return;
    }
    $img = technorapper_social_image();
    if (!$img) {
        return;
    }
    echo '<meta property="og:image" content="' . esc_url($img) . '" />' . "\n";
    echo '<meta property="og:image:secure_url" content="' . esc_url($img) . '" />' . "\n";
    echo '<meta property="og:image:alt" content="' . esc_attr(wp_strip_all_tags(wp_get_document_title())) . '" />' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($img) . '" />' . "\n";
}
add_action('wp_head', 'technorapper_og_fallback', 40);

// Public RSS discovery is intentionally disabled; AI Wire consumes curated feeds internally.
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'feed_links_extra', 3);

function technorapper_focus_keyphrase_text($title, $slug = '')
{
    $title = html_entity_decode(wp_strip_all_tags((string) $title), ENT_QUOTES, 'UTF-8');
    $title = preg_replace('/\s+/u', ' ', trim($title));
    $title = preg_replace('/\s*[\|\x{2013}\x{2014}]\s*TechnoRapper.*$/iu', '', $title);
    $words = preg_split('/\s+/u', $title, -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) > 8) {
        $words = array_slice($words, 0, 8);
    }
    $phrase = implode(' ', $words);
    if ($phrase === '') {
        $phrase = trim(str_replace('-', ' ', (string) $slug));
    }
    return $phrase;
}

function technorapper_aioseo_focus_keyphrase($post_id, $post)
{
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        return;
    }
    if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish') {
        return;
    }
    if (!class_exists('\AIOSEO\Plugin\Common\Models\Post')) {
        return;
    }
    $phrase = technorapper_focus_keyphrase_text($post->post_title, $post->post_name);
    if ($phrase === '') {
        return;
    }
    $row = \AIOSEO\Plugin\Common\Models\Post::getPost($post_id);
    $kp = $row->keyphrases;
    if (is_string($kp)) {
        $kp = json_decode($kp);
    }
    if (is_object($kp) && !empty($kp->focus->keyphrase)) {
        return;
    }
    if (!is_object($kp)) {
        $kp = \AIOSEO\Plugin\Common\Models\Post::getKeyphrasesDefaults();
    }
    if (!isset($kp->focus) || !is_object($kp->focus)) {
        $kp->focus = (object) array(
            'keyphrase' => '',
            'score'     => 0,
            'analysis'  => (object) array(),
        );
    }
    $kp->focus->keyphrase = $phrase;
    $row->keyphrases = $kp;
    $row->save();
}
add_action('save_post_post', 'technorapper_aioseo_focus_keyphrase', 99, 2);

function technorapper_content_img_alts($content)
{
    $content = preg_replace('/<img[^>]*\bbrief\b[^>]*>/i', '', $content, 1);
    $content = preg_replace('/<img[^>]*align=["\']left["\'][^>]*>/i', '', $content, 1);
    $title = wp_strip_all_tags(get_the_title());
    if ($title === '') {
        return $content;
    }
    return preg_replace_callback('/<img\b[^>]*>/i', function ($matches) use ($title) {
        $tag = $matches[0];
        if (preg_match('/\balt\s*=\s*(["\'])([^"\']*)\1/', $tag, $alt) && trim(html_entity_decode($alt[2], ENT_QUOTES, 'UTF-8')) !== '') {
            return $tag;
        }
        $tag = preg_replace('/\salt=("[^"]*"|\'[^\']*\')/', '', $tag);
        return preg_replace('/<img\b/i', '<img alt="' . esc_attr($title) . '"', $tag, 1);
    }, $content);
}
add_filter('the_content', 'technorapper_content_img_alts', 20);

function technorapper_site_kit_adsense_settings()
{
    $settings = get_option('googlesitekit_adsense_settings');
    return is_array($settings) ? $settings : array();
}

function technorapper_site_kit_adsense_client()
{
    $settings = technorapper_site_kit_adsense_settings();
    if (empty($settings['clientID'])) {
        return '';
    }
    return preg_replace('/[^a-z0-9-]/i', '', (string) $settings['clientID']);
}

function technorapper_site_kit_adsense_connected()
{
    if (technorapper_site_kit_adsense_client() !== '') {
        return true;
    }
    $settings = technorapper_site_kit_adsense_settings();
    return !empty($settings['useSnippet']) || !empty($settings['accountSetupComplete']);
}

function technorapper_adsense_client()
{
    $client = apply_filters('technorapper_adsense_client', get_theme_mod('adsense_client', ''));
    $client = preg_replace('/[^a-z0-9-]/i', '', (string) $client);
    if ($client !== '') {
        return $client;
    }
    return technorapper_site_kit_adsense_client();
}

function technorapper_adsense_slot($which)
{
    $slot = apply_filters('technorapper_adsense_slot_' . $which, get_theme_mod('adsense_slot_' . $which, ''));
    return preg_replace('/[^0-9]/', '', (string) $slot);
}

function technorapper_ad_placeholder($kind = 'box')
{
    if (technorapper_site_kit_adsense_connected()) {
        $class = ($kind === 'banner' || $kind === 'inarticle') ? 'ad banner' : 'ad';
        return '<aside class="' . esc_attr($class) . '" aria-label="Advertisement"></aside>';
    }
    if (get_theme_mod('hide_ad_placeholders')) {
        return '';
    }
    $class = ($kind === 'banner' || $kind === 'inarticle') ? 'ad banner placeholder' : 'ad placeholder';
    $html  = '<aside class="' . esc_attr($class) . '" aria-label="Advertisement">';
    $html .= '<span>Advertisement</span>';
    $html .= '<small>Set your ads in Appearance → Customize → Ads</small>';
    $html .= '</aside>';
    return $html;
}

function technorapper_ad_markup($slot, $kind = 'box')
{
    $client = technorapper_adsense_client();
    $slot = preg_replace('/[^0-9]/', '', (string) $slot);
    $class = ($kind === 'banner' || $kind === 'inarticle') ? 'ad banner' : 'ad';
    if ($client !== '' && $slot !== '') {
        $html  = '<aside class="' . esc_attr($class) . '">';
        $html .= '<ins class="adsbygoogle" style="display:block;width:100%" data-ad-client="' . esc_attr($client) . '" data-ad-slot="' . esc_attr($slot) . '" data-ad-format="auto" data-full-width-responsive="true"></ins>';
        $html .= '<script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>';
        $html .= '</aside>';
        return $html;
    }
    return technorapper_ad_placeholder($kind);
}

function technorapper_ad_unit($slot, $kind = 'box')
{
    echo technorapper_ad_markup($slot, $kind);
}

function technorapper_ad_box()
{
    technorapper_ad_unit(technorapper_adsense_slot('box'), 'box');
}

function technorapper_ad_leader()
{
    technorapper_ad_unit(technorapper_adsense_slot('article'), 'inarticle');
}

function technorapper_ad_header()
{
    technorapper_ad_leader();
}

/**
 * Auto ads sometimes insert a banner above the homepage hero. Keep that
 * revenue, but move any unit that lands on the hero into the slot below it.
 */
function technorapper_home_ad_guard()
{
    if (!is_front_page()) {
        return;
    }
    ?>
    <script>
    (function () {
      var slot = document.querySelector('.home-ad');
      var hero = document.querySelector('.tr-lead, .home-hero');
      if (!slot || !hero) return;
      var parking = false;

      function park(node) {
        if (!node || node === slot || slot.contains(node) || node.contains(slot)) return;
        if (node.getAttribute('data-tr-parked') === '1') return;
        node.setAttribute('data-tr-parked', '1');
        node.style.position = 'static';
        node.style.inset = 'auto';
        node.style.transform = 'none';
        node.style.zIndex = 'auto';
        node.style.width = '100%';
        node.style.maxWidth = '100%';
        node.style.margin = '0';
        slot.appendChild(node);
      }

      function sweep() {
        if (parking) return;
        parking = true;
        var heroTop = hero.getBoundingClientRect().top;
        var nodes = document.querySelectorAll('.google-auto-placed, ins.adsbygoogle');
        for (var i = 0; i < nodes.length; i++) {
          var node = nodes[i].closest('.google-auto-placed') || nodes[i];
          if (slot.contains(node)) continue;
          if (node.closest('#tr-pulse, .tr-brief-hero, .tr-lead, .home-hero')) {
            park(node);
            continue;
          }
          var box = node.getBoundingClientRect();
          if (box.height > 40 && box.top < heroTop - 4) park(node);
        }
        parking = false;
      }

      sweep();
      var observer = new MutationObserver(sweep);
      observer.observe(document.body, {childList: true, subtree: true});
      window.setTimeout(function () { observer.disconnect(); }, 12000);
    })();
    </script>
    <?php
}
add_action('wp_footer', 'technorapper_home_ad_guard', 20);

function technorapper_content_ads($content)
{
    if (is_admin() || is_feed() || !is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $slot = technorapper_adsense_slot('article');
    $live = technorapper_adsense_client() !== '' && $slot !== '';
    $end  = $live ? technorapper_ad_markup($slot, 'inarticle') : technorapper_ad_placeholder('inarticle');
    if (!$live) {
        return $content . $end;
    }
    $mid = technorapper_ad_markup($slot, 'inarticle');
    $parts = preg_split('/<\/p>/i', $content, 3);
    if (count($parts) >= 3) {
        $content = $parts[0] . '</p>' . $parts[1] . '</p>' . $mid . $parts[2];
    }
    return $content . $end;
}
add_filter('the_content', 'technorapper_content_ads', 30);

/**
 * Allowed TR Pulse density values for desktop and mobile Customizer settings.
 */
function technorapper_pulse_layout_choices()
{
    return array(
        'full'    => 'Full',
        'compact' => 'Compact',
        'minimal' => 'Minimal',
    );
}

function technorapper_sanitize_pulse_layout($value)
{
    $value = sanitize_key((string) $value);
    $choices = technorapper_pulse_layout_choices();
    return isset($choices[$value]) ? $value : 'compact';
}

/**
 * Read a TR Pulse layout for one viewport. Mobile and desktop are independent.
 *
 * @param string $device desktop|mobile
 * @return string full|compact|minimal
 */
function technorapper_pulse_layout($device = 'desktop')
{
    $device = ($device === 'mobile') ? 'mobile' : 'desktop';
    $defaults = array(
        'desktop' => 'compact',
        'mobile'  => 'minimal',
    );
    $value = get_theme_mod('tr_pulse_' . $device . '_layout', $defaults[$device]);
    $value = technorapper_sanitize_pulse_layout($value);
    return apply_filters('technorapper_pulse_' . $device . '_layout', $value);
}

/**
 * Whether a TR Pulse part should render for one viewport.
 * Size (full/compact/minimal) only changes density; these toggles control parts.
 *
 * @param string $device desktop|mobile
 * @param string $part  dek|metrics|pipeline|cta
 * @return bool
 */
function technorapper_pulse_shows($device, $part)
{
    $device = ($device === 'mobile') ? 'mobile' : 'desktop';
    $part = sanitize_key((string) $part);
    $defaults = array(
        'desktop' => array(
            'dek'      => true,
            'metrics'  => true,
            'pipeline' => true,
            'cta'      => true,
        ),
        'mobile' => array(
            'dek'      => false,
            'metrics'  => true,
            'pipeline' => false,
            'cta'      => true,
        ),
    );
    if (!isset($defaults[$device][$part])) {
        return false;
    }

    $mod = 'tr_pulse_' . $device . '_show_' . $part;
    $value = (bool) get_theme_mod($mod, $defaults[$device][$part]);
    return (bool) apply_filters('technorapper_pulse_' . $device . '_show_' . $part, $value);
}

/**
 * Classes that apply independent desktop and mobile TR Pulse presentation.
 */
function technorapper_pulse_classes()
{
    $desktop = technorapper_pulse_layout('desktop');
    $mobile = technorapper_pulse_layout('mobile');
    $classes = array(
        'ai-newsroom-banner',
        'tr-pulse',
        'is-desktop-' . $desktop,
        'is-mobile-' . $mobile,
    );

    foreach (array('dek', 'metrics', 'pipeline', 'cta') as $part) {
        if (technorapper_pulse_shows('desktop', $part)) {
            $classes[] = 'show-desktop-' . $part;
        } else {
            $classes[] = 'hide-desktop-' . $part;
        }
        if (technorapper_pulse_shows('mobile', $part)) {
            $classes[] = 'show-mobile-' . $part;
        } else {
            $classes[] = 'hide-mobile-' . $part;
        }
    }

    return apply_filters('technorapper_pulse_classes', $classes);
}

function technorapper_customize_register($wp_customize)
{
    $wp_customize->add_section('technorapper_ads', array(
        'title'       => 'Ads',
        'description' => 'Paste slot IDs for the theme units. If Google Site Kit is connected, its AdSense client is used automatically and empty slots stay hidden so Site Kit can place ads.',
    ));
    $wp_customize->add_setting('adsense_client', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('adsense_client', array(
        'label'       => 'Ad client',
        'description' => 'Example: ca-pub-xxxxxxxxxxxxxxxx',
        'section'     => 'technorapper_ads',
        'type'        => 'text',
    ));
    foreach (array('box' => 'Sidebar slot', 'article' => 'In-article slot') as $key => $label) {
        $id = 'adsense_slot_' . $key;
        $wp_customize->add_setting($id, array(
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
        ));
        $wp_customize->add_control($id, array(
            'label'   => $label,
            'section' => 'technorapper_ads',
            'type'    => 'text',
        ));
    }
    $wp_customize->add_setting('hide_ad_placeholders', array(
        'default'           => false,
        'sanitize_callback' => 'wp_validate_boolean',
    ));
    $wp_customize->add_control('hide_ad_placeholders', array(
        'label'   => 'Hide ad placeholders until units are connected',
        'section' => 'technorapper_ads',
        'type'    => 'checkbox',
    ));
    $wp_customize->add_section('technorapper_desks', array(
        'title' => 'Desks',
    ));
    $wp_customize->add_setting('desk_slugs', array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    $wp_customize->add_control('desk_slugs', array(
        'label'       => 'Desk category slugs',
        'description' => 'Comma-separated category slugs, in order. Leave empty to use matching defaults or your busiest categories.',
        'section'     => 'technorapper_desks',
        'type'        => 'text',
    ));

    $wp_customize->add_section('technorapper_youtube', array(
        'title'       => 'YouTube',
        'description' => 'The homepage reads the channel public feed and splits it into videos and Shorts. No API key. Clear the channel ID to hide the shelf.',
    ));
    $wp_customize->add_setting('youtube_show_home', array(
        'default'           => true,
        'sanitize_callback' => 'wp_validate_boolean',
    ));
    $wp_customize->add_control('youtube_show_home', array(
        'label'   => 'Show videos and Shorts on the homepage',
        'section' => 'technorapper_youtube',
        'type'    => 'checkbox',
    ));
    $wp_customize->add_setting('youtube_channel_id', array(
        'default'           => technorapper_youtube_default_channel_id(),
        'sanitize_callback' => 'technorapper_youtube_sanitize_channel_id',
    ));
    $wp_customize->add_control('youtube_channel_id', array(
        'label'       => 'Channel ID',
        'description' => 'Starts with UC. The TechnoRapper channel is UCMquNqZlAew8YcK-r3F3TqQ.',
        'section'     => 'technorapper_youtube',
        'type'        => 'text',
    ));
    $wp_customize->add_setting('youtube_channel_url', array(
        'default'           => technorapper_youtube_default_channel_url(),
        'sanitize_callback' => 'technorapper_youtube_sanitize_channel_url',
    ));
    $wp_customize->add_control('youtube_channel_url', array(
        'label'       => 'Channel URL',
        'description' => 'Example: https://www.youtube.com/@techno.rapper',
        'section'     => 'technorapper_youtube',
        'type'        => 'text',
    ));

    $wp_customize->add_section('technorapper_pulse', array(
        'title'       => 'TR Pulse',
        'description' => 'Desktop and mobile are separate. Minimal keeps the banner short on phones so the lead story stays higher.',
    ));

    $layout_choices = technorapper_pulse_layout_choices();
    $devices = array(
        'desktop' => array(
            'label'   => 'Desktop',
            'layout'  => 'compact',
            'parts'   => array(
                'dek'      => true,
                'metrics'  => true,
                'pipeline' => true,
                'cta'      => true,
            ),
        ),
        'mobile' => array(
            'label'   => 'Mobile',
            'layout'  => 'minimal',
            'parts'   => array(
                'dek'      => false,
                'metrics'  => true,
                'pipeline' => false,
                'cta'      => true,
            ),
        ),
    );
    $part_labels = array(
        'dek'      => 'Show description',
        'metrics'  => 'Show metrics',
        'pipeline' => 'Show pipeline steps',
        'cta'      => 'Show How AI Wire Works',
    );

    foreach ($devices as $device => $config) {
        $layout_id = 'tr_pulse_' . $device . '_layout';
        $wp_customize->add_setting($layout_id, array(
            'default'           => $config['layout'],
            'sanitize_callback' => 'technorapper_sanitize_pulse_layout',
        ));
        $wp_customize->add_control($layout_id, array(
            'label'       => $config['label'] . ' size',
            'description' => $device === 'mobile'
                ? 'Controls padding and type on phones. Use the checkboxes below to hide parts.'
                : 'Compact matches the thin desktop strip. Full adds more padding.',
            'section'     => 'technorapper_pulse',
            'type'        => 'select',
            'choices'     => $layout_choices,
        ));

        foreach ($part_labels as $part => $part_label) {
            $part_id = 'tr_pulse_' . $device . '_show_' . $part;
            $wp_customize->add_setting($part_id, array(
                'default'           => $config['parts'][$part],
                'sanitize_callback' => 'wp_validate_boolean',
            ));
            $wp_customize->add_control($part_id, array(
                'label'   => $config['label'] . ': ' . $part_label,
                'section' => 'technorapper_pulse',
                'type'    => 'checkbox',
            ));
        }
    }
}
add_action('customize_register', 'technorapper_customize_register');

function technorapper_assign_menus()
{
    $locations = get_theme_mod('nav_menu_locations', array());
    if (!empty($locations['primary'])) {
        return;
    }
    $menus = wp_get_nav_menus();
    foreach ($menus as $menu) {
        $name = strtolower($menu->name . ' ' . $menu->slug);
        if (strpos($name, 'primary') !== false || strpos($name, 'main') !== false) {
            $locations['primary'] = (int) $menu->term_id;
            set_theme_mod('nav_menu_locations', $locations);
            break;
        }
    }
}
add_action('after_switch_theme', 'technorapper_assign_menus');
add_action('after_switch_theme', 'flush_rewrite_rules');

function technorapper_content_width()
{
    $GLOBALS['content_width'] = 760;
}
add_action('after_setup_theme', 'technorapper_content_width', 0);

function technorapper_menu_fallback()
{
    echo '<ul>';
    foreach (technorapper_desks() as $desk) {
        $term = technorapper_desk_term($desk[0]);
        if (!$term) {
            continue;
        }
        $on = is_category($term->term_id) ? ' aria-current="page"' : '';
        echo '<li><a href="' . esc_url(get_category_link($term)) . '"' . $on . '>' . esc_html($desk[1]) . '</a></li>';
    }
    $contact = get_page_by_path('contact-us-page');
    if ($contact) {
        echo '<li><a href="' . esc_url(get_permalink($contact)) . '">Contact Us</a></li>';
    }
    echo '</ul>';
}

function technorapper_site_pages()
{
    $pages = array();
    foreach (array('about', 'editorial-standards', 'corrections', 'contact-us-page', 'work-with-us', 'support-center', 'privacy-policy') as $slug) {
        $page = get_page_by_path($slug);
        if ($page && $page->post_status === 'publish') {
            $pages[] = $page;
        }
    }
    return $pages;
}

function technorapper_drawer_item($url, $label, $current = false, $children = array())
{
    $has_sub = !empty($children);
    echo '<li class="drawer-item' . ($has_sub ? ' has-sub' : '') . ($current ? ' is-current' : '') . '">';
    echo '<div class="drawer-row">';
    echo '<a href="' . esc_url($url) . '"' . ($current ? ' aria-current="page"' : '') . '>';
    echo '<span class="tick" aria-hidden="true"></span>' . esc_html($label);
    echo '</a>';
    if ($has_sub) {
        echo '<button type="button" class="drawer-more" aria-expanded="false" aria-label="' . esc_attr(sprintf('Show %s sections', $label)) . '">+</button>';
    }
    echo '</div>';
    if ($has_sub) {
        echo '<ul class="drawer-sub">';
        foreach ($children as $child) {
            $child_on = !empty($child['current']);
            echo '<li class="drawer-item' . ($child_on ? ' is-current' : '') . '">';
            echo '<div class="drawer-row">';
            echo '<a href="' . esc_url($child['url']) . '"' . ($child_on ? ' aria-current="page"' : '') . '>' . esc_html($child['label']) . '</a>';
            echo '</div></li>';
        }
        echo '</ul>';
    }
    echo '</li>';
}

function technorapper_drawer_fallback()
{
    echo '<ul class="drawer-list">';
    foreach (technorapper_desks() as $desk) {
        $term = technorapper_desk_term($desk[0]);
        if (!$term) {
            continue;
        }
        $kids = get_categories(array(
            'taxonomy'   => 'category',
            'parent'     => (int) $term->term_id,
            'hide_empty' => true,
        ));
        $children = array();
        foreach ($kids as $child) {
            $children[] = array(
                'url'     => get_category_link($child),
                'label'   => $child->name,
                'current' => is_category($child->term_id),
            );
        }
        technorapper_drawer_item(
            get_category_link($term),
            $desk[1],
            is_category($term->term_id),
            $children
        );
    }
    echo '</ul>';
}

function technorapper_drawer()
{
    ?>
    <div class="drawer-backdrop" data-drawer-close></div>
    <aside id="site-drawer" class="drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" aria-hidden="true" inert>
      <div class="drawer-head">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
          <span class="wordmark" id="drawer-title">Techno<em>Rapper</em></span>
        </a>
        <button class="drawer-close" type="button" data-drawer-close>
          <span aria-hidden="true">&times;</span>
          <span class="screen-reader-text">Close menu</span>
        </button>
      </div>
      <nav class="drawer-nav" aria-label="Sections">
        <?php
        wp_nav_menu(array(
            'theme_location' => 'primary',
            'container'      => false,
            'menu_class'     => 'drawer-list',
            'fallback_cb'    => 'technorapper_drawer_fallback',
            'walker'         => class_exists('Technorapper_Drawer_Walker') ? new Technorapper_Drawer_Walker() : null,
            'depth'          => 2,
        ));
        ?>
      </nav>
      <?php $pages = technorapper_site_pages(); ?>
      <?php if ($pages) : ?>
      <nav class="drawer-meta" aria-label="About the site">
        <?php foreach ($pages as $page) : ?>
          <a href="<?php echo esc_url(get_permalink($page)); ?>"><?php echo esc_html(get_the_title($page)); ?></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <p class="drawer-copy">© <?php echo esc_html(wp_date('Y')); ?> TechnoRapper · Powered by AI Wire</p>
    </aside>
    <?php
}

if (class_exists('Walker_Nav_Menu')) {
    class Technorapper_Drawer_Walker extends Walker_Nav_Menu
    {
        public function start_lvl(&$output, $depth = 0, $args = null)
        {
            $output .= '<ul class="drawer-sub">';
        }

        public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
        {
            $classes = empty($item->classes) ? array() : (array) $item->classes;
            $has_children = in_array('menu-item-has-children', $classes, true);
            $current = in_array('current-menu-item', $classes, true)
                || in_array('current-menu-ancestor', $classes, true)
                || in_array('current-menu-parent', $classes, true);
            $title = wp_strip_all_tags(apply_filters('the_title', $item->title, $item->ID));
            $li = array('drawer-item');
            if ($has_children) {
                $li[] = 'has-sub';
            }
            if ($current) {
                $li[] = 'is-current';
            }
            $output .= '<li class="' . esc_attr(implode(' ', $li)) . '">';
            $output .= '<div class="drawer-row">';
            $output .= '<a href="' . esc_url($item->url) . '"' . ($current ? ' aria-current="page"' : '') . '>';
            if ((int) $depth === 0) {
                $output .= '<span class="tick" aria-hidden="true"></span>';
            }
            $output .= esc_html($title);
            $output .= '</a>';
            if ($has_children) {
                $output .= '<button type="button" class="drawer-more" aria-expanded="false" aria-label="' . esc_attr(sprintf('Show %s sections', $title)) . '">+</button>';
            }
            $output .= '</div>';
        }

        public function end_el(&$output, $item, $depth = 0, $args = null)
        {
            $output .= '</li>';
        }
    }
}
