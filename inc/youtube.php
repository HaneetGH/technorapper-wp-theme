<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Homepage shelf for a configurable YouTube channel.
 * The public Atom feed needs no API key. Shorts use /shorts/ links;
 * longer uploads use /watch links.
 */

function technorapper_youtube_default_channel_id()
{
    return 'UCMquNqZlAew8YcK-r3F3TqQ';
}

function technorapper_youtube_default_channel_url()
{
    return 'https://www.youtube.com/@techno.rapper';
}

function technorapper_youtube_valid_id($id)
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', (string) $id);
}

function technorapper_youtube_sanitize_channel_id($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $value)) {
        return $value;
    }
    return '';
}

function technorapper_youtube_sanitize_channel_url($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (function_exists('esc_url_raw')) {
        $url = esc_url_raw($url);
    }
    if ($url === '') {
        return '';
    }
    $parts = function_exists('wp_parse_url') ? wp_parse_url($url) : parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return '';
    }
    $host = strtolower((string) preg_replace('/^www\./', '', (string) $parts['host']));
    if (!in_array($host, array('youtube.com', 'm.youtube.com'), true)) {
        return '';
    }
    $path = isset($parts['path']) ? (string) $parts['path'] : '';
    $path = preg_replace('#/(featured|videos|shorts|streams|playlists|community)/?$#i', '', $path);
    $path = rtrim((string) $path, '/');
    return 'https://www.youtube.com' . $path;
}

/**
 * One setting: a channel URL, an @handle, or a UC channel ID.
 * Empty hides the shelf.
 */
function technorapper_youtube_sanitize_channel($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $value)) {
        return $value;
    }
    if (preg_match('/^@([A-Za-z0-9._-]{3,30})$/', $value, $handle)) {
        return 'https://www.youtube.com/@' . $handle[1];
    }
    if (!preg_match('#^https?://#i', $value) && preg_match('/^[A-Za-z0-9._-]{3,30}$/', $value)) {
        return 'https://www.youtube.com/@' . $value;
    }
    return technorapper_youtube_sanitize_channel_url($value);
}

function technorapper_youtube_channel_input()
{
    $value = technorapper_youtube_default_channel_url();
    if (function_exists('get_theme_mods')) {
        $mods = get_theme_mods();
        if (is_array($mods) && array_key_exists('youtube_channel', $mods)) {
            $value = (string) $mods['youtube_channel'];
        } elseif (is_array($mods) && !empty($mods['youtube_channel_url'])) {
            $value = (string) $mods['youtube_channel_url'];
        } elseif (is_array($mods) && !empty($mods['youtube_channel_id'])) {
            $value = (string) $mods['youtube_channel_id'];
        }
    } elseif (function_exists('get_theme_mod')) {
        $value = (string) get_theme_mod('youtube_channel', $value);
    }
    $value = technorapper_youtube_sanitize_channel($value);
    if (function_exists('apply_filters')) {
        $filtered = apply_filters('technorapper_youtube_channel', $value);
        if ($filtered === '' || $filtered === null) {
            return '';
        }
        $clean = technorapper_youtube_sanitize_channel($filtered);
        if ($clean !== '') {
            $value = $clean;
        }
    }
    return $value;
}

function technorapper_youtube_id_from_channel($value)
{
    $value = trim((string) $value);
    if (preg_match('/^UC[A-Za-z0-9_-]{22}$/', $value)) {
        return $value;
    }
    if (preg_match('#/channel/(UC[A-Za-z0-9_-]{22})(?:/|$)#', $value, $match)) {
        return $match[1];
    }
    return '';
}

function technorapper_youtube_id_from_html($html)
{
    $html = (string) $html;
    if (preg_match('#rel="canonical" href="https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})"#', $html, $match)) {
        return $match[1];
    }
    if (preg_match('/"externalId":"(UC[A-Za-z0-9_-]{22})"/', $html, $match)) {
        return $match[1];
    }
    if (preg_match('/"browseId":"(UC[A-Za-z0-9_-]{22})"/', $html, $match)) {
        return $match[1];
    }
    return '';
}

function technorapper_youtube_lookup_channel_id($url)
{
    $url = technorapper_youtube_sanitize_channel_url($url);
    if ($url === '' || !function_exists('wp_remote_get')) {
        return '';
    }
    $response = wp_remote_get($url, array(
        'timeout'             => 5,
        'redirection'         => 3,
        'limit_response_size' => 1500000,
        'user-agent'          => 'Mozilla/5.0 (compatible; TechnoRapper/1.12)',
    ));
    if (!function_exists('is_wp_error') || is_wp_error($response)) {
        return '';
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code < 200 || $code >= 300) {
        return '';
    }
    return technorapper_youtube_id_from_html((string) wp_remote_retrieve_body($response));
}

function technorapper_youtube_resolve_id($input)
{
    $direct = technorapper_youtube_id_from_channel($input);
    if ($direct !== '') {
        return $direct;
    }
    $url = technorapper_youtube_sanitize_channel_url($input);
    if ($url === '') {
        return '';
    }
    if ($url === technorapper_youtube_default_channel_url()) {
        return technorapper_youtube_default_channel_id();
    }

    $key = 'technorapper_yt_id_' . md5($url);
    if (function_exists('get_transient')) {
        $cached = get_transient($key);
        if ($cached === '0') {
            return '';
        }
        if (is_string($cached) && technorapper_youtube_sanitize_channel_id($cached) !== '') {
            return $cached;
        }
    }

    $id = technorapper_youtube_lookup_channel_id($url);
    if (function_exists('set_transient')) {
        $day = defined('DAY_IN_SECONDS') ? DAY_IN_SECONDS : 86400;
        $minute = defined('MINUTE_IN_SECONDS') ? MINUTE_IN_SECONDS : 60;
        set_transient($key, $id !== '' ? $id : '0', $id !== '' ? 7 * $day : 15 * $minute);
    }
    return $id;
}

function technorapper_youtube_channel_id()
{
    $input = technorapper_youtube_channel_input();
    if ($input === '') {
        return '';
    }
    $id = technorapper_youtube_resolve_id($input);
    if (function_exists('apply_filters')) {
        $id = technorapper_youtube_sanitize_channel_id(apply_filters('technorapper_youtube_channel_id', $id));
    }
    return $id;
}

function technorapper_youtube_channel_url()
{
    $input = technorapper_youtube_channel_input();
    if ($input === '') {
        return '';
    }
    if (technorapper_youtube_sanitize_channel_id($input) !== '') {
        $url = 'https://www.youtube.com/channel/' . $input;
    } else {
        $url = technorapper_youtube_sanitize_channel_url($input);
    }
    if ($url === '') {
        return '';
    }
    if (function_exists('apply_filters')) {
        $filtered = technorapper_youtube_sanitize_channel_url(apply_filters('technorapper_youtube_channel_url', $url));
        if ($filtered !== '') {
            $url = $filtered;
        }
    }
    return $url;
}

function technorapper_youtube_enabled()
{
    $show = true;
    if (function_exists('get_theme_mod')) {
        $show = (bool) get_theme_mod('youtube_show_home', true);
    }
    if (function_exists('apply_filters')) {
        $show = (bool) apply_filters('technorapper_youtube_show_home', $show);
    }
    return $show && technorapper_youtube_channel_id() !== '';
}

function technorapper_youtube_links($url)
{
    $url = technorapper_youtube_sanitize_channel_url($url);
    if ($url === '') {
        return array();
    }
    return array(
        'channel' => $url,
        'videos'  => $url . '/videos',
        'shorts'  => $url . '/shorts',
    );
}

function technorapper_youtube_parse_feed($xml)
{
    $xml = (string) $xml;
    if ($xml === '' || strlen($xml) > 500000) {
        return array();
    }
    if (stripos($xml, '<entry') === false) {
        return array();
    }
    if (preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
        return array();
    }
    if (!function_exists('simplexml_load_string')) {
        return array();
    }

    $previous = libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$feed) {
        return array();
    }

    $items = array();
    foreach ($feed->entry as $entry) {
        $item = technorapper_youtube_entry($entry);
        if ($item) {
            $items[] = $item;
        }
        if (count($items) >= 30) {
            break;
        }
    }
    return $items;
}

function technorapper_youtube_entry($entry)
{
    $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
    $id = trim((string) $yt->videoId);
    if (!technorapper_youtube_valid_id($id)) {
        return null;
    }

    $title = trim((string) $entry->title);
    $title = trim((string) preg_replace('/\s+/', ' ', $title));
    if ($title === '') {
        return null;
    }

    $href = '';
    foreach ($entry->link as $link) {
        if ((string) $link['rel'] === 'alternate') {
            $href = (string) $link['href'];
            break;
        }
    }
    $kind = (strpos($href, '/shorts/') !== false) ? 'short' : 'video';
    $url = $kind === 'short'
        ? 'https://www.youtube.com/shorts/' . $id
        : 'https://www.youtube.com/watch?v=' . $id;

    return array(
        'id'        => $id,
        'title'     => $title,
        'url'       => $url,
        'kind'      => $kind,
        'published' => trim((string) $entry->published),
    );
}

function technorapper_youtube_sort_newest($a, $b)
{
    return strcmp((string) ($b['published'] ?? ''), (string) ($a['published'] ?? ''));
}

/**
 * Keep a short memory of long videos. Shorts publish often enough to
 * push a video out of YouTube's 15-item feed before the next homepage refresh.
 */
function technorapper_youtube_compose($channel_id, $fresh)
{
    $videos = array();
    $shorts = array();
    foreach ((array) $fresh as $item) {
        if (!is_array($item) || empty($item['id']) || empty($item['kind'])) {
            continue;
        }
        if (!technorapper_youtube_valid_id($item['id'])) {
            continue;
        }
        if ($item['kind'] === 'video') {
            $videos[$item['id']] = $item;
        } elseif ($item['kind'] === 'short') {
            $shorts[] = $item;
        }
    }

    $channel_id = technorapper_youtube_sanitize_channel_id($channel_id);
    $seen_key = 'technorapper_yt_seen_' . md5($channel_id);
    if ($channel_id !== '' && function_exists('get_option')) {
        $stored = get_option($seen_key, array());
        if (is_array($stored)) {
            foreach ($stored as $item) {
                if (!is_array($item) || empty($item['id']) || ($item['kind'] ?? '') !== 'video') {
                    continue;
                }
                if (!technorapper_youtube_valid_id($item['id']) || isset($videos[$item['id']])) {
                    continue;
                }
                $videos[$item['id']] = $item;
            }
        }
    }

    $video_list = array_values($videos);
    usort($video_list, 'technorapper_youtube_sort_newest');
    $video_list = array_slice($video_list, 0, 8);
    if ($channel_id !== '' && function_exists('update_option')) {
        update_option($seen_key, $video_list, false);
    }

    return array_merge(array_slice($video_list, 0, 4), array_slice($shorts, 0, 8));
}

function technorapper_youtube_split($items, $video_limit = 4, $short_limit = 8)
{
    $videos = array();
    $shorts = array();
    $video_limit = max(0, (int) $video_limit);
    $short_limit = max(0, (int) $short_limit);
    foreach ((array) $items as $item) {
        if (!is_array($item) || empty($item['id']) || empty($item['kind'])) {
            continue;
        }
        if (!technorapper_youtube_valid_id($item['id'])) {
            continue;
        }
        if ($item['kind'] === 'video' && count($videos) < $video_limit) {
            $videos[] = $item;
        } elseif ($item['kind'] === 'short' && count($shorts) < $short_limit) {
            $shorts[] = $item;
        }
    }
    return array(
        'videos' => $videos,
        'shorts' => $shorts,
    );
}

function technorapper_youtube_display_title($title)
{
    $title = trim((string) preg_replace('/\s+/', ' ', (string) $title));
    $clean = trim((string) preg_replace('/\s*#shorts(?:feed)?\b/iu', '', $title));
    $clean = trim((string) preg_replace('/\s+/', ' ', $clean));
    return $clean !== '' ? $clean : $title;
}

function technorapper_youtube_thumbnail($item)
{
    $id = $item['id'];
    if (($item['kind'] ?? '') === 'short') {
        return 'https://i.ytimg.com/vi/' . $id . '/oardefault.jpg';
    }
    return 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
}

function technorapper_youtube_date_label($published)
{
    $published = trim((string) $published);
    if ($published === '') {
        return '';
    }
    try {
        $dt = new DateTime($published);
    } catch (Exception $e) {
        return '';
    }
    if (function_exists('wp_date')) {
        return wp_date('M j, Y', $dt->getTimestamp());
    }
    return $dt->format('M j, Y');
}

function technorapper_youtube_datetime($published)
{
    $published = trim((string) $published);
    if ($published === '') {
        return '';
    }
    try {
        $dt = new DateTime($published);
    } catch (Exception $e) {
        return '';
    }
    return $dt->format('c');
}

function technorapper_youtube_fetch_feed($channel_id)
{
    $channel_id = technorapper_youtube_sanitize_channel_id($channel_id);
    if ($channel_id === '' || !function_exists('wp_remote_get')) {
        return '';
    }
    $home = function_exists('home_url') ? home_url('/') : 'https://technorapper.com/';
    $response = wp_remote_get(
        'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode($channel_id),
        array(
            'timeout'     => 4,
            'redirection' => 2,
            'user-agent'  => 'TechnoRapper/1.12 (+' . $home . ')',
        )
    );
    if (!function_exists('is_wp_error') || is_wp_error($response)) {
        return '';
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code < 200 || $code >= 300) {
        return '';
    }
    $body = (string) wp_remote_retrieve_body($response);
    if ($body === '' || strlen($body) > 500000) {
        return '';
    }
    return $body;
}

function technorapper_youtube_items()
{
    $channel_id = technorapper_youtube_channel_id();
    if ($channel_id === '') {
        return array();
    }
    $key = 'technorapper_yt_' . md5($channel_id);
    if (function_exists('get_transient')) {
        $cached = get_transient($key);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $xml = technorapper_youtube_fetch_feed($channel_id);
    $parsed = $xml !== '' ? technorapper_youtube_parse_feed($xml) : array();
    if (!$parsed) {
        if (function_exists('get_option')) {
            $backup = get_option($key . '_backup', array());
            if (is_array($backup)) {
                return $backup;
            }
        }
        return array();
    }

    $items = technorapper_youtube_compose($channel_id, $parsed);
    $ttl = defined('HOUR_IN_SECONDS') ? 3 * HOUR_IN_SECONDS : 10800;
    if (function_exists('set_transient')) {
        set_transient($key, $items, $ttl);
    }
    if (function_exists('update_option')) {
        update_option($key . '_backup', $items, false);
    }
    return $items;
}

function technorapper_youtube_markup($items, $channel_url)
{
    $split = technorapper_youtube_split($items, 4, 8);
    if (!$split['videos'] && !$split['shorts']) {
        return '';
    }
    $links = technorapper_youtube_links($channel_url);

    ob_start();
    ?>
    <section class="yt-shelf" aria-labelledby="yt-shelf-title">
      <div class="section-head">
        <div>
          <span class="section-kicker"><?php echo esc_html__('YouTube', 'technorapper'); ?></span>
          <h2 id="yt-shelf-title"><?php echo esc_html__('Videos and Shorts', 'technorapper'); ?></h2>
        </div>
        <?php if (!empty($links['channel'])) : ?>
          <a class="section-more" href="<?php echo esc_url($links['channel']); ?>">
            <?php echo esc_html__('Watch channel', 'technorapper'); ?> <span aria-hidden="true">→</span>
          </a>
        <?php endif; ?>
      </div>

      <?php if ($split['videos']) : ?>
      <div class="yt-row">
        <div class="yt-row__head">
          <h3><?php echo esc_html__('Videos', 'technorapper'); ?></h3>
          <?php if (!empty($links['videos'])) : ?>
            <a href="<?php echo esc_url($links['videos']); ?>">
              <?php echo esc_html__('All videos', 'technorapper'); ?> <span aria-hidden="true">→</span>
            </a>
          <?php endif; ?>
        </div>
        <div class="yt-videos">
          <?php foreach ($split['videos'] as $index => $item) :
              technorapper_youtube_video_card($item, $index);
          endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($split['shorts']) : ?>
      <div class="yt-row">
        <div class="yt-row__head">
          <h3><?php echo esc_html__('Shorts', 'technorapper'); ?></h3>
          <?php if (!empty($links['shorts'])) : ?>
            <a href="<?php echo esc_url($links['shorts']); ?>">
              <?php echo esc_html__('All Shorts', 'technorapper'); ?> <span aria-hidden="true">→</span>
            </a>
          <?php endif; ?>
        </div>
        <div class="yt-shorts">
          <?php foreach ($split['shorts'] as $index => $item) :
              technorapper_youtube_short_card($item, $index);
          endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function technorapper_youtube_video_card($item, $index = 0)
{
    $title = technorapper_youtube_display_title($item['title'] ?? '');
    $when = technorapper_youtube_date_label($item['published'] ?? '');
    $datetime = technorapper_youtube_datetime($item['published'] ?? '');
    $loading = ((int) $index < 4) ? 'eager' : 'lazy';
    ?>
    <article class="yt-card">
      <a class="yt-card__media" href="<?php echo esc_url($item['url']); ?>" data-yt-id="<?php echo esc_attr($item['id']); ?>" data-yt-kind="video" data-yt-title="<?php echo esc_attr($title); ?>">
        <img src="<?php echo esc_url(technorapper_youtube_thumbnail($item)); ?>" alt="" width="480" height="360" loading="<?php echo esc_attr($loading); ?>" decoding="async">
        <span class="yt-play" aria-hidden="true"><span></span></span>
        <span class="screen-reader-text"><?php echo esc_html(sprintf(__('Play %s', 'technorapper'), $title)); ?></span>
      </a>
      <div class="yt-card__copy">
        <h3><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($title); ?></a></h3>
        <?php if ($when !== '') : ?>
          <time datetime="<?php echo esc_attr($datetime); ?>"><?php echo esc_html($when); ?></time>
        <?php endif; ?>
      </div>
    </article>
    <?php
}

function technorapper_youtube_short_card($item, $index = 0)
{
    $title = technorapper_youtube_display_title($item['title'] ?? '');
    $fallback = 'https://i.ytimg.com/vi/' . $item['id'] . '/frame0.jpg';
    // A sideways row often skips lazy images that are already on screen.
    $loading = ((int) $index < 6) ? 'eager' : 'lazy';
    ?>
    <article class="yt-short">
      <a class="yt-short__media" href="<?php echo esc_url($item['url']); ?>" data-yt-id="<?php echo esc_attr($item['id']); ?>" data-yt-kind="short" data-yt-title="<?php echo esc_attr($title); ?>">
        <img src="<?php echo esc_url(technorapper_youtube_thumbnail($item)); ?>" alt="" width="1080" height="1920" loading="<?php echo esc_attr($loading); ?>" decoding="async" data-yt-fallback="<?php echo esc_url($fallback); ?>">
        <span class="yt-play" aria-hidden="true"><span></span></span>
        <span class="screen-reader-text"><?php echo esc_html(sprintf(__('Play %s', 'technorapper'), $title)); ?></span>
      </a>
      <h3><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($title); ?></a></h3>
    </article>
    <?php
}

function technorapper_youtube_render()
{
    if (!technorapper_youtube_enabled()) {
        return '';
    }
    return technorapper_youtube_markup(technorapper_youtube_items(), technorapper_youtube_channel_url());
}
