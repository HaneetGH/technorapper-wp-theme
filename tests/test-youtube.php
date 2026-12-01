<?php
require_once __DIR__ . '/bootstrap.php';

$GLOBALS['technorapper_test_options'] = array();
$GLOBALS['technorapper_test_theme_mods'] = null;

function get_theme_mods()
{
    return $GLOBALS['technorapper_test_theme_mods'];
}

function get_option($key, $default = false)
{
    if (!array_key_exists($key, $GLOBALS['technorapper_test_options'])) {
        return $default;
    }
    return $GLOBALS['technorapper_test_options'][$key];
}

function update_option($key, $value, $autoload = null)
{
    unset($autoload);
    $GLOBALS['technorapper_test_options'][$key] = $value;
    return true;
}

require_once dirname(__DIR__) . '/inc/youtube.php';

$failures = 0;
$passes = 0;

function tr_yt_assert($ok, $message)
{
    global $failures, $passes;
    if ($ok) {
        $passes++;
        echo "ok  {$message}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$message}\n";
}

function tr_yt_feed()
{
    return '<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <yt:videoId>KTmQ5e1YlAE</yt:videoId>
    <title>No Breach, Says Anthropic. &lt;script&gt;alert(1)&lt;/script&gt;</title>
    <link rel="alternate" href="https://www.youtube.com/shorts/KTmQ5e1YlAE"/>
    <published>2026-12-01T05:33:10+00:00</published>
  </entry>
  <entry>
    <yt:videoId>9K-44xcjqcU</yt:videoId>
    <title>Why Are Marvel Universes Collapsing?</title>
    <link rel="alternate" href="https://www.youtube.com/shorts/9K-44xcjqcU"/>
    <published>2026-11-28T07:48:46+00:00</published>
  </entry>
  <entry>
    <yt:videoId>bcrsX7zgIo0</yt:videoId>
    <title>Why Anthropic Paused Its Next AI Model</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=bcrsX7zgIo0"/>
    <published>2026-12-01T05:29:38+00:00</published>
  </entry>
  <entry>
    <yt:videoId>NOT-AN-ID</yt:videoId>
    <title>Rejected</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=NOT-AN-ID"/>
    <published>2026-12-01T05:00:00+00:00</published>
  </entry>
  <entry>
    <yt:videoId>2jaZspqqgXI</yt:videoId>
    <title></title>
    <link rel="alternate" href="https://www.youtube.com/watch?v=2jaZspqqgXI"/>
    <published>2026-11-30T05:51:13+00:00</published>
  </entry>
  <entry>
    <yt:videoId>-T7duhVRR-0</yt:videoId>
    <title>Sony Experia Z demo</title>
    <link rel="alternate" href="javascript:alert(1)"/>
    <published>2013-12-01T08:00:00+00:00</published>
  </entry>
</feed>';
}

tr_yt_assert(technorapper_youtube_sanitize_channel_id('UCMquNqZlAew8YcK-r3F3TqQ') === 'UCMquNqZlAew8YcK-r3F3TqQ', 'channel id is accepted');
tr_yt_assert(technorapper_youtube_sanitize_channel_id('') === '', 'blank channel id stays blank');
tr_yt_assert(technorapper_youtube_sanitize_channel_id('https://youtube.com/@techno.rapper') === '', 'a channel URL is not stored as an id');
tr_yt_assert(technorapper_youtube_sanitize_channel_id('UCshort') === '', 'short channel ids are rejected');

tr_yt_assert(
    technorapper_youtube_sanitize_channel_url('https://www.youtube.com/@techno.rapper/videos') === 'https://www.youtube.com/@techno.rapper',
    'channel URL drops a tab suffix'
);
tr_yt_assert(
    technorapper_youtube_sanitize_channel_url('https://m.youtube.com/@techno.rapper/shorts') === 'https://www.youtube.com/@techno.rapper',
    'mobile channel URL is normalized'
);
tr_yt_assert(technorapper_youtube_sanitize_channel_url('javascript:alert(1)') === '', 'javascript channel URLs are rejected');
tr_yt_assert(technorapper_youtube_sanitize_channel_url('https://example.com/@techno.rapper') === '', 'non-YouTube hosts are rejected');

$links = technorapper_youtube_links('https://www.youtube.com/@techno.rapper');
tr_yt_assert($links['videos'] === 'https://www.youtube.com/@techno.rapper/videos', 'videos tab URL is built from the channel');
tr_yt_assert($links['shorts'] === 'https://www.youtube.com/@techno.rapper/shorts', 'shorts tab URL is built from the channel');

tr_yt_assert(technorapper_youtube_parse_feed('<!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><feed></feed>') === array(), 'doctype feeds are rejected');
tr_yt_assert(technorapper_youtube_parse_feed('<feed></feed>') === array(), 'feeds with no entries are empty');
tr_yt_assert(technorapper_youtube_parse_feed('not xml') === array(), 'malformed feeds are empty');

$items = technorapper_youtube_parse_feed(tr_yt_feed());
tr_yt_assert(count($items) === 4, 'valid entries are kept and bad ids or empty titles are dropped');
tr_yt_assert($items[0]['kind'] === 'short' && $items[0]['id'] === 'KTmQ5e1YlAE', 'shorts links are classified as shorts');
tr_yt_assert($items[0]['url'] === 'https://www.youtube.com/shorts/KTmQ5e1YlAE', 'short URL is rebuilt from the video id');
tr_yt_assert($items[1]['id'] === '9K-44xcjqcU' && $items[1]['kind'] === 'short', 'hyphenated short ids are kept');
tr_yt_assert($items[2]['kind'] === 'video' && $items[2]['url'] === 'https://www.youtube.com/watch?v=bcrsX7zgIo0', 'watch links stay videos');
tr_yt_assert($items[3]['kind'] === 'video' && $items[3]['url'] === 'https://www.youtube.com/watch?v=-T7duhVRR-0', 'a bad alternate link cannot change the watch URL');
tr_yt_assert(strpos($items[0]['title'], '<script>') !== false, 'titles stay as text for later escaping');
tr_yt_assert(technorapper_youtube_display_title('Hello #shortsfeed') === 'Hello', 'shortsfeed hashtags are hidden on the card');
tr_yt_assert(technorapper_youtube_display_title('Part 3/3 #shorts') === 'Part 3/3', 'shorts hashtags are hidden on the card');

tr_yt_assert(
    technorapper_youtube_thumbnail($items[0]) === 'https://i.ytimg.com/vi/KTmQ5e1YlAE/oardefault.jpg',
    'shorts use the vertical thumbnail'
);
tr_yt_assert(
    technorapper_youtube_thumbnail($items[2]) === 'https://i.ytimg.com/vi/bcrsX7zgIo0/hqdefault.jpg',
    'videos use the landscape thumbnail'
);

$split = technorapper_youtube_split($items, 4, 8);
tr_yt_assert(count($split['videos']) === 2 && count($split['shorts']) === 2, 'split keeps each kind');

$extra = $items;
for ($i = 0; $i < 6; $i++) {
    $extra[] = array(
        'id' => 'abcdefghij' . $i,
        'title' => 'Extra ' . $i,
        'url' => 'https://www.youtube.com/watch?v=abcdefghij' . $i,
        'kind' => 'video',
        'published' => '2026-01-0' . ($i + 1) . 'T00:00:00+00:00',
    );
}
tr_yt_assert(count(technorapper_youtube_split($extra, 4, 8)['videos']) === 4, 'video shelf stops at four');

$html = technorapper_youtube_markup($items, 'https://www.youtube.com/@techno.rapper/videos');
tr_yt_assert(strpos($html, 'yt-shelf') !== false, 'markup renders the shelf');
tr_yt_assert(strpos($html, 'https://www.youtube.com/@techno.rapper/videos') !== false, 'markup links the videos tab');
tr_yt_assert(strpos($html, 'https://www.youtube.com/@techno.rapper/shorts') !== false, 'markup links the shorts tab');
tr_yt_assert(strpos($html, 'data-yt-kind="short"') !== false, 'short cards are marked');
tr_yt_assert(strpos($html, 'data-yt-kind="video"') !== false, 'video cards are marked');
tr_yt_assert(strpos($html, '<iframe') === false, 'players are not embedded until a thumbnail is chosen');
tr_yt_assert(strpos($html, 'youtube-nocookie.com') === false, 'no third-party player is on the first paint');
tr_yt_assert(strpos($html, '&lt;script&gt;') !== false, 'titles are escaped');
tr_yt_assert(strpos($html, '<script>') === false, 'raw script tags from titles are not printed');
tr_yt_assert(substr_count($html, 'data-yt-id="') === 4, 'each kept upload gets one play link');
tr_yt_assert(technorapper_youtube_markup(array(), 'https://www.youtube.com/@techno.rapper') === '', 'an empty shelf is not rendered');

$first = technorapper_youtube_compose('UCMquNqZlAew8YcK-r3F3TqQ', array(
    $items[2],
    $items[0],
));
$second = technorapper_youtube_compose('UCMquNqZlAew8YcK-r3F3TqQ', array(
    array(
        'id' => 'VBiCmwICBMM',
        'title' => 'How Hackers Use AI Agents',
        'url' => 'https://www.youtube.com/watch?v=VBiCmwICBMM',
        'kind' => 'video',
        'published' => '2026-12-02T05:00:00+00:00',
    ),
    $items[1],
));
$second_ids = array();
foreach ($second as $row) {
    if ($row['kind'] === 'video') {
        $second_ids[] = $row['id'];
    }
}
tr_yt_assert(in_array('VBiCmwICBMM', $second_ids, true) && in_array('bcrsX7zgIo0', $second_ids, true), 'older videos stay on the shelf after they leave the latest feed');
tr_yt_assert($second[0]['id'] === 'VBiCmwICBMM', 'newest remembered video is first');
tr_yt_assert($first[0]['kind'] === 'video', 'compose returns videos before shorts');

tr_yt_assert(technorapper_youtube_sanitize_channel('@Other.Channel') === 'https://www.youtube.com/@Other.Channel', 'an @handle is saved as a channel URL');
tr_yt_assert(technorapper_youtube_sanitize_channel('other.channel') === 'https://www.youtube.com/@other.channel', 'a bare handle is saved as a channel URL');
tr_yt_assert(
    technorapper_youtube_sanitize_channel('https://m.youtube.com/@techno.rapper/shorts') === 'https://www.youtube.com/@techno.rapper',
    'a mobile channel URL is saved without the Shorts tab'
);
tr_yt_assert(technorapper_youtube_sanitize_channel('UCMquNqZlAew8YcK-r3F3TqQ') === 'UCMquNqZlAew8YcK-r3F3TqQ', 'a channel ID can be saved on its own');
tr_yt_assert(technorapper_youtube_sanitize_channel('javascript:alert(1)') === '', 'a script channel is rejected');
tr_yt_assert(technorapper_youtube_sanitize_channel('https://example.com/@nope') === '', 'a non-YouTube channel is rejected');
tr_yt_assert(technorapper_youtube_sanitize_channel('') === '', 'a blank channel stays blank');

tr_yt_assert(
    technorapper_youtube_id_from_channel('https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv/videos') === 'UCabcdefghijklmnopqrstuv',
    'a channel URL carries its ID'
);
tr_yt_assert(technorapper_youtube_id_from_channel('https://www.youtube.com/@other.channel') === '', 'a handle URL does not invent an ID');
tr_yt_assert(
    technorapper_youtube_id_from_html('<link rel="canonical" href="https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv">') === 'UCabcdefghijklmnopqrstuv',
    'channel HTML canonical link yields the ID'
);
tr_yt_assert(
    technorapper_youtube_id_from_html('{"externalId":"UCMquNqZlAew8YcK-r3F3TqQ"}') === 'UCMquNqZlAew8YcK-r3F3TqQ',
    'channel HTML externalId yields the ID'
);

tr_yt_assert(technorapper_youtube_channel_id() === 'UCMquNqZlAew8YcK-r3F3TqQ', 'the default channel resolves without a network call');
tr_yt_assert(technorapper_youtube_channel_url() === 'https://www.youtube.com/@techno.rapper', 'the default channel link is the handle');

$GLOBALS['technorapper_test_theme_mods'] = array(
    'youtube_channel_id' => 'UCabcdefghijklmnopqrstuv',
);
tr_yt_assert(technorapper_youtube_channel_id() === 'UCabcdefghijklmnopqrstuv', 'an older channel ID setting is still used');
tr_yt_assert(technorapper_youtube_channel_url() === 'https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv', 'an older channel ID setting builds its channel link');

$GLOBALS['technorapper_test_theme_mods'] = array(
    'youtube_channel' => 'https://www.youtube.com/@chosen.channel',
);
tr_yt_assert(technorapper_youtube_channel_url() === 'https://www.youtube.com/@chosen.channel', 'the channel setting chooses which channel to link');
tr_yt_assert(technorapper_youtube_channel_id() === '', 'an unknown handle is not guessed without a lookup');

$GLOBALS['technorapper_test_theme_mods'] = array(
    'youtube_channel' => '',
);
tr_yt_assert(technorapper_youtube_channel_input() === '', 'clearing the channel removes it');
tr_yt_assert(technorapper_youtube_channel_url() === '', 'clearing the channel removes its link');

add_filter('technorapper_youtube_channel', function () {
    return 'https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv';
});
tr_yt_assert(technorapper_youtube_channel_id() === 'UCabcdefghijklmnopqrstuv', 'a filter can choose the channel');
tr_yt_assert(technorapper_youtube_channel_url() === 'https://www.youtube.com/channel/UCabcdefghijklmnopqrstuv', 'a filter updates the channel link');

echo "\n{$passes} passed, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
