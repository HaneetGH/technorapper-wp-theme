<?php
require_once __DIR__ . '/bootstrap.php';

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1)
    {
        unset($hook, $callback, $priority, $accepted_args);
    }
}

if (!function_exists('remove_action')) {
    function remove_action($hook, $callback, $priority = 10)
    {
        unset($hook, $callback, $priority);
    }
}

$GLOBALS['technorapper_test_categories'] = array();

function get_the_category($post_id = 0)
{
    $post_id = (int) $post_id;
    if (!isset($GLOBALS['technorapper_test_categories'][$post_id])) {
        return array();
    }
    return $GLOBALS['technorapper_test_categories'][$post_id];
}

require_once dirname(__DIR__) . '/functions.php';

$failures = 0;
$passes = 0;

function tr_layout_assert($ok, $message)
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

function tr_layout_post($id, $slug)
{
    $post = (object) array('ID' => (int) $id);
    $GLOBALS['technorapper_test_categories'][(int) $id] = array(
        (object) array('slug' => $slug),
    );
    return $post;
}

function tr_layout_ids($posts)
{
    $ids = array();
    foreach ((array) $posts as $post) {
        $ids[] = (int) $post->ID;
    }
    return $ids;
}

function tr_layout_section($sections, $slug)
{
    foreach ((array) $sections as $section) {
        if ($section[0] === $slug) {
            return $section[1];
        }
    }
    return array();
}

$desks = array(
    array('apple', 'Apple'),
    array('ai', 'AI'),
    array('android', 'Android'),
    array('comics', 'Comics'),
    array('tech', 'News'),
);

$posts = array(
    tr_layout_post(1, 'comics'),
    tr_layout_post(2, 'tech'),
    tr_layout_post(3, 'tech'),
    tr_layout_post(4, 'comics'),
    tr_layout_post(5, 'comics'),
    tr_layout_post(6, 'tech'),
    tr_layout_post(7, 'comics'),
    tr_layout_post(8, 'tech'),
    tr_layout_post(9, 'comics'),
    tr_layout_post(10, 'tech'),
    tr_layout_post(11, 'comics'),
    tr_layout_post(12, 'tech'),
    tr_layout_post(13, 'comics'),
    tr_layout_post(14, 'comics'),
    tr_layout_post(15, 'comics'),
);

$home = technorapper_home_layout($posts, $desks);
tr_layout_assert((int) $home['hero']->ID === 1, 'newest Comics story can be the lead');
tr_layout_assert(tr_layout_ids($home['side']) === array(2, 3, 4), 'side stories are the next newest posts, including Comics');
tr_layout_assert(in_array(4, tr_layout_ids($home['side']), true), 'Comics fills a side slot when it is among the newest');
tr_layout_assert(!in_array(1, tr_layout_ids($home['side']), true), 'the lead is not repeated in side stories');
tr_layout_assert(!array_intersect(array(5, 7, 9, 11, 13, 14, 15), tr_layout_ids($home['latest'])), 'Latest Stories leaves unused Comics for the Comics desk');
tr_layout_assert(tr_layout_ids(tr_layout_section($home['sections'], 'comics')) === array(5, 7, 9, 11), 'Comics desk row keeps leftover Comics stories');

$news_lead = array(
    tr_layout_post(21, 'tech'),
    tr_layout_post(22, 'comics'),
    tr_layout_post(23, 'tech'),
    tr_layout_post(24, 'apple'),
    tr_layout_post(25, 'comics'),
    tr_layout_post(26, 'comics'),
    tr_layout_post(27, 'comics'),
    tr_layout_post(28, 'comics'),
    tr_layout_post(29, 'comics'),
);
$home_news = technorapper_home_layout($news_lead, $desks);
tr_layout_assert((int) $home_news['hero']->ID === 21, 'newest News story stays the lead when it is newest');
tr_layout_assert(tr_layout_ids($home_news['side']) === array(22, 23, 24), 'Comics takes a side slot when it is the next newest story');
tr_layout_assert(tr_layout_ids(tr_layout_section($home_news['sections'], 'comics')) === array(25, 26, 27, 28), 'Comics desk row still lists unused Comics stories');

$comics_only = array(
    tr_layout_post(31, 'comics'),
    tr_layout_post(32, 'comics'),
    tr_layout_post(33, 'comics'),
    tr_layout_post(34, 'comics'),
    tr_layout_post(35, 'comics'),
);
$home_comics = technorapper_home_layout($comics_only, $desks);
tr_layout_assert((int) $home_comics['hero']->ID === 31, 'a Comics-only list still has a lead');
tr_layout_assert(tr_layout_ids($home_comics['side']) === array(32, 33, 34), 'Comics-only side stories stay newest-first');
tr_layout_assert(tr_layout_ids($home_comics['latest']) === array(), 'Latest Stories leaves unused Comics for the Comics desk');
tr_layout_assert(tr_layout_ids(tr_layout_section($home_comics['sections'], 'comics')) === array(35), 'Comics desk row remains after hero slots are filled');

echo "{$passes} passed, {$failures} failed\n";
exit($failures ? 1 : 0);
