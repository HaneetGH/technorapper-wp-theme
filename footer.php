</div></main>
<footer class="site-footer">
  <div class="wrap">
    <nav aria-label="Footer">
      <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
      <a href="<?php echo esc_url(home_url('/api/')); ?>">TechnoRapper API docs</a>
      <a href="<?php echo esc_url(home_url('/agents/')); ?>">Agent instructions</a>
      <a href="<?php echo esc_url(home_url('/cli/')); ?>">TechnoRapper CLI</a>
      <a href="<?php echo esc_url(home_url('/api-versioning/')); ?>">API versioning</a>
      <a href="https://github.com/HaneetGH">GitHub</a>
      <?php $youtube_channel = technorapper_youtube_channel_url(); ?>
      <?php if ($youtube_channel) : ?>
      <a href="<?php echo esc_url($youtube_channel); ?>">YouTube</a>
      <?php endif; ?>
      <a href="<?php echo esc_url(home_url('/openapi.json')); ?>">OpenAPI specification</a>
      <?php
      foreach (technorapper_desks() as $desk) {
          $term = technorapper_desk_term($desk[0]);
          if ($term) {
              echo '<a href="' . esc_url(get_category_link($term)) . '">' . esc_html($desk[1]) . '</a>';
          }
      }
      foreach (technorapper_site_pages() as $page) {
          echo '<a href="' . esc_url(get_permalink($page)) . '">' . esc_html(get_the_title($page)) . '</a>';
      }
      ?>
    </nav>
    <p class="copy">© <?php echo esc_html(wp_date('Y')); ?> TechnoRapper · Powered by AI Wire</p>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
