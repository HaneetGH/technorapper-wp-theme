<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enquiry types accepted by the theme contact form.
 *
 * @return array<string, string>
 */
function technorapper_contact_topics()
{
    return array(
        'general'     => 'General enquiry',
        'editorial'   => 'Editorial feedback',
        'partnership' => 'Partnership',
        'correction'  => 'Correction',
        'support'     => 'Website support',
        'work'        => 'Work with us',
    );
}

/**
 * Straighten curly quotes inside shortcodes so WordPress can parse them.
 *
 * @param string $content Post content.
 * @return string
 */
function technorapper_normalize_shortcode_quotes($content)
{
    if (!is_string($content) || $content === '' || strpos($content, '[') === false) {
        return $content;
    }

    return preg_replace_callback('/\[[^\[\]]+\]/u', function ($matches) {
        return str_replace(
            array(
                "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", "\u{2033}", "\u{2032}",
                '&#8220;', '&#8221;', '&#8216;', '&#8217;', '&#8243;', '&#8242;', '&quot;',
            ),
            array('"', '"', "'", "'", '"', "'", '"', '"', "'", "'", '"', "'", '"'),
            $matches[0]
        );
    }, $content);
}

/**
 * Drop a leading H1 from page content. The theme already prints the page title.
 *
 * @param string $content Page content.
 * @return string
 */
function technorapper_strip_leading_page_heading($content)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }

    return preg_replace('/^\s*<h1\b[^>]*>.*?<\/h1>/is', '', $content, 1);
}

/**
 * True when markup already contains a usable contact form.
 *
 * @param string $content Page content.
 * @return bool
 */
function technorapper_content_has_contact_form($content)
{
    if (!is_string($content) || $content === '') {
        return false;
    }

    return (bool) preg_match('/<form\b[^>]*class=("|\')[^"\']*\bcontact-form\b/i', $content)
        || (bool) preg_match('/<form\b[^>]*\bwpforms-form\b/i', $content);
}

/**
 * Replace leftover form shortcodes that never rendered.
 *
 * @param string $content Page content.
 * @return string
 */
function technorapper_replace_unrendered_form_shortcodes($content)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }

    $form = technorapper_contact_form_markup();
    $pattern = '/(?:<p>\s*)?\[(?:wpforms|contact-form-7|contact-form)\b[^\]]*\](?:\s*<\/p>)?/iu';
    $replaced = preg_replace($pattern, $form, $content, -1, $count);
    if (!is_string($replaced)) {
        return $content;
    }

    return $replaced;
}

/**
 * Pages that should always offer the theme contact form.
 *
 * @return bool
 */
function technorapper_page_needs_contact_form()
{
    if (!function_exists('is_page')) {
        return false;
    }

    return is_page(array('contact-us-page', 'support-center', 'work-with-us'));
}

/**
 * Prepare static page content for the theme layout.
 *
 * @param string $content Page content.
 * @return string
 */
function technorapper_prepare_page_content($content)
{
    if (is_admin() || !is_page() || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $content = technorapper_strip_leading_page_heading($content);
    $content = technorapper_replace_unrendered_form_shortcodes($content);

    if (technorapper_content_has_contact_form($content)) {
        $GLOBALS['technorapper_contact_form_rendered'] = true;
    } elseif (technorapper_page_needs_contact_form()) {
        $content .= technorapper_contact_form_markup();
    }

    return $content;
}

/**
 * Current contact-form notice from the query string.
 *
 * @return string sent|invalid|error|empty
 */
function technorapper_contact_notice()
{
    if (empty($_GET['contact'])) {
        return '';
    }

    $notice = sanitize_key(wp_unslash($_GET['contact']));
    return in_array($notice, array('sent', 'invalid', 'error'), true) ? $notice : '';
}

/**
 * Render the theme contact form.
 *
 * @param array $args {
 *     @type string $notice sent|invalid|error
 *     @type array  $values Previous field values.
 * }
 * @return string
 */
function technorapper_contact_form_markup($args = array())
{
    $GLOBALS['technorapper_contact_form_rendered'] = true;

    $notice = isset($args['notice']) ? (string) $args['notice'] : technorapper_contact_notice();
    $values = isset($args['values']) && is_array($args['values']) ? $args['values'] : array();
    $topics = technorapper_contact_topics();
    $action = function_exists('get_permalink') ? get_permalink() : '';
    if (!$action && function_exists('home_url')) {
        $action = home_url('/');
    }

    $name    = isset($values['name']) ? (string) $values['name'] : '';
    $email   = isset($values['email']) ? (string) $values['email'] : '';
    $topic   = isset($values['topic']) ? (string) $values['topic'] : 'general';
    $message = isset($values['message']) ? (string) $values['message'] : '';
    if (!isset($topics[$topic])) {
        $topic = 'general';
    }

    ob_start();
    ?>
<section class="contact-panel" aria-labelledby="contact-form-heading">
  <h2 id="contact-form-heading">Send a message</h2>
  <?php if ($notice === 'sent') : ?>
    <p class="contact-status contact-status--ok" role="status">Thanks. Your message is with the TechnoRapper team.</p>
  <?php elseif ($notice === 'invalid') : ?>
    <p class="contact-status contact-status--error" role="alert">Check the highlighted fields and send the message again.</p>
  <?php elseif ($notice === 'error') : ?>
    <p class="contact-status contact-status--error" role="alert">The message could not be sent. Email <a href="mailto:contactus@technorapper.com">contactus@technorapper.com</a> instead.</p>
  <?php endif; ?>
  <form class="contact-form" method="post" action="<?php echo esc_url($action); ?>">
    <?php wp_nonce_field('technorapper_contact', 'technorapper_contact_nonce'); ?>
    <input type="hidden" name="technorapper_contact_submit" value="1">
    <div class="contact-hp" aria-hidden="true">
      <label for="tr-contact-company">Company</label>
      <input id="tr-contact-company" type="text" name="tr_company" value="" tabindex="-1" autocomplete="off">
    </div>
    <div class="field">
      <label for="tr-contact-name">Name <span aria-hidden="true">*</span></label>
      <input id="tr-contact-name" name="tr_name" type="text" autocomplete="name" required maxlength="100" value="<?php echo esc_attr($name); ?>">
    </div>
    <div class="field">
      <label for="tr-contact-email">Email <span aria-hidden="true">*</span></label>
      <input id="tr-contact-email" name="tr_email" type="email" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" required maxlength="120" value="<?php echo esc_attr($email); ?>">
    </div>
    <div class="field">
      <label for="tr-contact-topic">Enquiry type <span aria-hidden="true">*</span></label>
      <select id="tr-contact-topic" name="tr_topic" required>
        <?php foreach ($topics as $value => $label) : ?>
          <option value="<?php echo esc_attr($value); ?>"<?php selected($topic, $value); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="tr-contact-message">Message <span aria-hidden="true">*</span></label>
      <textarea id="tr-contact-message" name="tr_message" required minlength="10" maxlength="5000" rows="7"><?php echo esc_textarea($message); ?></textarea>
    </div>
    <p class="contact-hint">Do not send passwords, payment details, or other sensitive information.</p>
    <button type="submit">Send message</button>
  </form>
</section>
    <?php
    return (string) ob_get_clean();
}

/**
 * Whether the theme already printed the contact form on this request.
 *
 * @return bool
 */
function technorapper_contact_form_was_rendered()
{
    return !empty($GLOBALS['technorapper_contact_form_rendered']);
}

/**
 * Print the contact form.
 */
function technorapper_render_contact_form()
{
    echo technorapper_contact_form_markup();
}

/**
 * Validate and send a contact-form submission.
 */
function technorapper_handle_contact_form()
{
    if (empty($_POST['technorapper_contact_submit'])) {
        return;
    }

    $redirect = wp_get_referer();
    if (!$redirect) {
        $redirect = home_url('/');
    }

    $nonce = isset($_POST['technorapper_contact_nonce']) ? sanitize_text_field(wp_unslash($_POST['technorapper_contact_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'technorapper_contact')) {
        wp_safe_redirect(add_query_arg('contact', 'error', $redirect));
        exit;
    }

    $honeypot = isset($_POST['tr_company']) ? trim((string) wp_unslash($_POST['tr_company'])) : '';
    if ($honeypot !== '') {
        wp_safe_redirect(add_query_arg('contact', 'sent', $redirect));
        exit;
    }

    $name    = isset($_POST['tr_name']) ? sanitize_text_field(wp_unslash($_POST['tr_name'])) : '';
    $email   = isset($_POST['tr_email']) ? sanitize_email(wp_unslash($_POST['tr_email'])) : '';
    $topic   = isset($_POST['tr_topic']) ? sanitize_key(wp_unslash($_POST['tr_topic'])) : '';
    $message = isset($_POST['tr_message']) ? sanitize_textarea_field(wp_unslash($_POST['tr_message'])) : '';
    $topics  = technorapper_contact_topics();

    $name_ok    = ($name !== '' && strlen($name) <= 100);
    $email_ok   = (bool) is_email($email);
    $topic_ok   = isset($topics[$topic]);
    $message_ok = (strlen($message) >= 10 && strlen($message) <= 5000);

    if (!$name_ok || !$email_ok || !$topic_ok || !$message_ok) {
        wp_safe_redirect(add_query_arg('contact', 'invalid', $redirect));
        exit;
    }

    $to = apply_filters('technorapper_contact_recipient', 'contactus@technorapper.com');
    $to = sanitize_email((string) $to);
    if (!$to) {
        $to = 'contactus@technorapper.com';
    }

    $subject = sprintf('[TechnoRapper] %s from %s', $topics[$topic], $name);
    $body    = "Name: {$name}\nEmail: {$email}\nEnquiry: {$topics[$topic]}\n\n{$message}\n";
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'Reply-To: ' . $name . ' <' . $email . '>',
    );

    $sent = wp_mail($to, $subject, $body, $headers);
    wp_safe_redirect(add_query_arg('contact', $sent ? 'sent' : 'error', $redirect));
    exit;
}

add_filter('the_content', 'technorapper_normalize_shortcode_quotes', 8);
add_filter('the_content', 'technorapper_prepare_page_content', 12);
add_action('template_redirect', 'technorapper_handle_contact_form');
