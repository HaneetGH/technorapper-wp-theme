<?php
get_header();
the_post();
$needs_form = technorapper_page_needs_contact_form();
?>
<article class="static-page<?php echo $needs_form ? ' static-page--contact' : ''; ?>">
  <header class="page-h">
    <h1><?php the_title(); ?></h1>
  </header>
  <div class="page-body">
    <?php the_content(); ?>
    <?php
    if ($needs_form && !technorapper_contact_form_was_rendered()) {
        technorapper_render_contact_form();
    }
    ?>
  </div>
</article>
<?php
get_footer();
