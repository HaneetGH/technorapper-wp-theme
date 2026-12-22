<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Read-only AI Wire newsroom metrics for the last 7 days.
 *
 * Counts stories the reviewer actually judged. A row that was only ingested
 * from RSS (still title_pending, pending, or generated, or rejected on the
 * headline alone) is not included.
 *
 * Checked: the reviewer saved a verdict, or the story already passed into
 * reviewed / draft / published.
 * Validated: that verdict passed (reviewed, draft, or published).
 * Published: the story is live.
 *
 * The theme treats the plugin as optional: when AI Wire is inactive, this
 * section is not rendered.
 */
function technorapper_ai_wire_home_stats()
{
    if (!class_exists('TechnoRapper_AI_Wire')) {
        return null;
    }

    global $wpdb;
    $items_table = $wpdb->prefix . TechnoRapper_AI_Wire::TABLE_SUFFIX;
    $quarantine_table = $wpdb->prefix . TechnoRapper_AI_Wire::QUARANTINE_TABLE_SUFFIX;

    $items_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($items_table)));
    $quarantine_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($quarantine_table)));
    if ($items_exists !== $items_table) {
        return null;
    }

    $since = gmdate('Y-m-d H:i:s', time() - (30 * DAY_IN_SECONDS));
    $week_start = gmdate('Y-m-d H:i:s', time() - (7 * DAY_IN_SECONDS));
    $reviewed = "(review_json IS NOT NULL AND review_json <> '')";
    $passed = "status IN ('reviewed','draft','published')";
    $stats = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT
                SUM(CASE WHEN {$reviewed} THEN 1 ELSE 0 END) AS evaluated,
                SUM(CASE WHEN {$passed} THEN 1 ELSE 0 END) AS validated,
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN updated_at >= %s AND ({$reviewed} OR {$passed}) THEN 1 ELSE 0 END) AS checked_week,
                SUM(CASE WHEN updated_at >= %s AND {$passed} THEN 1 ELSE 0 END) AS validated_week,
                SUM(CASE WHEN updated_at >= %s AND status = 'published' THEN 1 ELSE 0 END) AS published_week
             FROM {$items_table}
             WHERE updated_at >= %s",
            $week_start,
            $week_start,
            $week_start,
            $week_start
        ),
        ARRAY_A
    );

    $rejected = 0;
    if ($quarantine_exists === $quarantine_table) {
        $rejected = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$quarantine_table} WHERE created_at >= %s",
                $since
            )
        );
    }

    if (!$stats) {
        return null;
    }

    return array(
        'evaluated'       => (int) ($stats['evaluated'] ?? 0),
        'validated'       => (int) ($stats['validated'] ?? 0),
        'rejected'        => $rejected,
        'published'       => (int) ($stats['published'] ?? 0),
        'checked_week'    => (int) ($stats['checked_week'] ?? 0),
        'validated_week'  => (int) ($stats['validated_week'] ?? 0),
        'published_week'  => (int) ($stats['published_week'] ?? 0),
    );
}

function technorapper_home_section($slug, $label, $posts)
{
    $term = technorapper_desk_term($slug);
    if (!$term || !$posts) { return; }
    ?>
    <section class="home-section">
      <div class="section-head">
        <div>
          <span class="section-kicker"><?php echo esc_html($label); ?></span>
          <h2><?php echo esc_html($term->name); ?></h2>
        </div>
        <a class="section-more" href="<?php echo esc_url(get_category_link($term)); ?>">View all <span aria-hidden="true">→</span></a>
      </div>
      <div class="home-cards">
        <?php foreach ($posts as $post) : $GLOBALS['post'] = $post; setup_postdata($post); ?>
          <article class="home-card">
            <a class="home-card-link" href="<?php the_permalink(); ?>">
              <div class="home-card-media">
                <?php $img = technorapper_first_image($post); if ($img) : ?>
                  <?php echo technorapper_img($img, get_the_title()); ?>
                <?php else : ?>
                  <span class="home-card-placeholder" aria-hidden="true"></span>
                <?php endif; ?>
              </div>
              <div class="home-card-copy">
                <span class="beat"><?php echo esc_html($term->name); ?></span>
                <h3><?php the_title(); ?></h3>
                <p><?php echo esc_html(technorapper_card_text($post, 20)); ?></p>
                <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('M j, Y')); ?></time>
              </div>
            </a>
          </article>
        <?php endforeach; wp_reset_postdata(); ?>
      </div>
    </section>
    <?php
}

/**
 * Print stories with the same card the desk sections already use.
 * The beat is the story's own desk, because the side and latest groups mix desks.
 */
function technorapper_home_story_cards($posts)
{
    if (!$posts) {
        return;
    }
    ?>
    <div class="home-cards">
      <?php foreach ($posts as $post) : $GLOBALS['post'] = $post; setup_postdata($post);
          $cats = get_the_category();
          $desk = ($cats && isset($cats[0])) ? $cats[0]->name : '';
      ?>
        <article class="home-card">
          <a class="home-card-link" href="<?php the_permalink(); ?>">
            <div class="home-card-media">
              <?php $img = technorapper_first_image($post); if ($img) : ?>
                <?php echo technorapper_img($img, get_the_title()); ?>
              <?php else : ?>
                <span class="home-card-placeholder" aria-hidden="true"></span>
              <?php endif; ?>
            </div>
            <div class="home-card-copy">
              <span class="beat"><?php echo esc_html($desk); ?></span>
              <h3><?php the_title(); ?></h3>
              <p><?php echo esc_html(technorapper_card_text($post, 20)); ?></p>
              <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('M j, Y')); ?></time>
            </div>
          </a>
        </article>
      <?php endforeach; wp_reset_postdata(); ?>
    </div>
    <?php
}

$home = technorapper_home_layout(technorapper_recent_posts(100), technorapper_desks());
$hero = $home['hero'];
$ai_stats = technorapper_ai_wire_home_stats();
$how_ai_url = home_url('/ai-wire/');
$source_count = $hero ? technorapper_source_count(technorapper_get_ai_disclosure($hero->ID)) : 0;
$desk_row = array(
    array('apple', 'Apple'),
    array('android', 'Android'),
    array('auto', 'Auto'),
    array('guides', 'Guides'),
);
$desk_posts = array();
foreach ($desk_row as $desk) {
    $slug = $desk[0];
    $post = null;
    foreach ($home['sections'] as $section) {
        if ($section[0] === $slug && !empty($section[1][0])) {
            $post = $section[1][0];
            break;
        }
    }
    if (!$post) {
        $term = technorapper_desk_term($slug);
        if ($term) {
            $found = get_posts(array(
                'numberposts' => 1,
                'category'    => (int) $term->term_id,
                'post_status' => 'publish',
            ));
            $post = $found ? $found[0] : null;
        }
    }
    $desk_posts[] = array($slug, $desk[1], $post);
}

$checked_week = $ai_stats ? (int) $ai_stats['checked_week'] : null;
$validated_week = $ai_stats ? (int) $ai_stats['validated_week'] : null;
$published_week = $ai_stats ? (int) $ai_stats['published_week'] : null;
?>

<div class="home-shell home-shell--brief">
  <section class="tr-brief-hero" aria-labelledby="tr-brief-title">
    <div class="tr-brief-hero__glow" aria-hidden="true"></div>
    <div class="tr-brief-hero__main">
      <p class="tr-brief-eyebrow"><span class="tr-brief-eyebrow__dash" aria-hidden="true"></span> AI-assisted reporting.</p>
      <h1 id="tr-brief-title">Technology, with the signal separated from the noise.</h1>
      <div class="tr-brief-actions">
        <a class="tr-brief-btn tr-brief-btn--primary" href="#today-brief">
          <span class="tr-brief-label tr-brief-label--full">Explore today’s brief</span>
          <span class="tr-brief-label tr-brief-label--short">Today’s brief</span>
          <span aria-hidden="true">→</span>
        </a>
        <a class="tr-brief-link" href="<?php echo esc_url($how_ai_url); ?>">
          <span class="tr-brief-label tr-brief-label--full">How AI Wire works</span>
          <span class="tr-brief-label tr-brief-label--short">How it works</span>
        </a>
      </div>
    </div>

    <aside class="tr-brief-today" aria-label="AI Wire last week">
      <div class="tr-brief-today__mesh" aria-hidden="true"></div>
      <div class="tr-brief-today__label">AI Wire <span aria-hidden="true">•</span> Last week</div>
      <dl class="tr-brief-today__stats">
        <div>
          <dt>Checked</dt>
          <dd><?php echo esc_html($checked_week !== null ? number_format_i18n($checked_week) : '—'); ?></dd>
        </div>
        <div>
          <dt>Validated</dt>
          <dd><?php echo esc_html($validated_week !== null ? number_format_i18n($validated_week) : '—'); ?></dd>
        </div>
        <div>
          <dt>Published</dt>
          <dd><?php echo esc_html($published_week !== null ? number_format_i18n($published_week) : '—'); ?></dd>
        </div>
      </dl>
    </aside>
  </section>

  <?php if ($hero) : $GLOBALS['post'] = $hero; setup_postdata($hero); $lead_cat = get_the_category(); ?>
  <section class="tr-lead" id="today-brief" aria-label="Lead story">
    <article class="tr-lead-card">
      <a class="tr-lead-media" href="<?php the_permalink(); ?>">
        <?php
        $img = technorapper_first_image($hero);
        if ($img) {
            echo technorapper_img($img, get_the_title(), true);
        } else {
            echo '<span class="tr-lead-placeholder" aria-hidden="true"></span>';
        }
        ?>
      </a>
      <div class="tr-lead-copy">
        <div class="tr-lead-meta">
          <span class="tr-lead-desk"><?php echo esc_html(($lead_cat && isset($lead_cat[0])) ? $lead_cat[0]->name : 'Top Story'); ?></span>
          <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('M j, Y')); ?></time>
        </div>
        <h2 class="tr-lead-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
        <p class="tr-lead-summary"><?php echo esc_html(technorapper_card_text($hero, 36)); ?></p>
        <?php if ($source_count) : ?>
          <p class="tr-evidence-pill"><?php echo esc_html(sprintf(_n('%d source cited', '%d sources cited', $source_count, 'technorapper'), $source_count)); ?></p>
        <?php endif; ?>
      </div>
    </article>
  </section>
  <?php wp_reset_postdata(); endif; ?>

  <?php if (!empty($home['side'])) : ?>
  <section class="home-section" aria-label="Side stories">
    <div class="section-head">
      <div>
        <span class="section-kicker">With the lead</span>
        <h2>Side stories</h2>
      </div>
    </div>
    <?php technorapper_home_story_cards($home['side']); ?>
  </section>
  <?php endif; ?>

  <?php if (!empty($home['latest'])) : ?>
  <section class="home-section" aria-label="Latest stories">
    <div class="section-head">
      <div>
        <span class="section-kicker">Fresh from TR Pulse</span>
        <h2>Latest Stories</h2>
      </div>
    </div>
    <?php technorapper_home_story_cards($home['latest']); ?>
  </section>
  <?php endif; ?>

  <section class="tr-desk-row" aria-label="Desks">
    <?php foreach ($desk_posts as $desk_item) :
        $slug = $desk_item[0];
        $label = $desk_item[1];
        $post = $desk_item[2];
        if (!$post) {
            continue;
        }
        $GLOBALS['post'] = $post;
        setup_postdata($post);
        ?>
      <article class="tr-desk-card">
        <a href="<?php the_permalink(); ?>">
          <div class="tr-desk-card__media">
            <?php
            $img = technorapper_first_image($post);
            if ($img) {
                echo technorapper_img($img, get_the_title());
            } else {
                echo '<span class="tr-desk-card__placeholder" aria-hidden="true"></span>';
            }
            ?>
          </div>
          <div class="tr-desk-card__copy">
            <span class="tr-desk-card__desk"><?php echo esc_html($label); ?></span>
            <h3><?php the_title(); ?></h3>
            <p><?php echo esc_html(technorapper_card_text($post, 18)); ?></p>
          </div>
        </a>
      </article>
    <?php endforeach; wp_reset_postdata(); ?>
  </section>

  <?php echo technorapper_youtube_render(); ?>

  <?php $banner = technorapper_ad_markup(technorapper_adsense_slot('article'), 'inarticle'); ?>
  <?php if ($banner !== '') : ?>
    <div class="home-ad"><?php echo $banner; ?></div>
  <?php endif; ?>

  <?php
  $featured_slugs = array('apple', 'android', 'auto', 'guides');
  foreach ($home['sections'] as $section) {
      $slug = $section[0];
      if (in_array($slug, $featured_slugs, true)) {
          continue;
      }
      $term = technorapper_desk_term($slug);
      if (!$term || empty($section[1])) {
          continue;
      }
      technorapper_home_section($slug, $term->name . ' Desk', $section[1]);
  }
  ?>

  <section class="home-newsletter" aria-label="Stay informed">
    <div>
      <span class="section-kicker">Stay in the loop</span>
      <h2>Technology worth knowing about.</h2>
      <p>Follow TechnoRapper for concise technology news. Read our editorial standards for details on how we use AI Wire.</p>
    </div>
    <a href="<?php echo esc_url(home_url('/contact-us-page/')); ?>">Get in touch <span aria-hidden="true">→</span></a>
  </section>
</div>
