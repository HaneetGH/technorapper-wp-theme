<?php
require_once __DIR__ . '/bootstrap.php';

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1)
    {
        unset($hook, $callback, $priority, $accepted_args);
    }
}

if (!function_exists('is_email')) {
    function is_email($email)
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('selected')) {
    function selected($selected, $current = true, $echo = true)
    {
        $result = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
        if ($echo) {
            echo $result;
        }
        return $result;
    }
}

if (!function_exists('esc_textarea')) {
    function esc_textarea($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('wp_nonce_field')) {
    function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $echo = true)
    {
        unset($action, $referer);
        $field = '<input type="hidden" name="' . esc_attr($name) . '" value="test-nonce">';
        if ($echo) {
            echo $field;
        }
        return $field;
    }
}

if (!function_exists('get_permalink')) {
    function get_permalink()
    {
        return 'https://technorapper.test/contact-us-page/';
    }
}

require_once dirname(__DIR__) . '/inc/contact-form.php';

$failures = 0;
$passes = 0;

function tr_page_assert($ok, $message)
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

$about = "<h1>About</h1>\n<p>TechnoRapper is a technology publication.</p>";
tr_page_assert(
    strpos(technorapper_strip_leading_page_heading($about), '<h1>') === false,
    'leading About heading is removed from page content'
);
tr_page_assert(
    strpos(technorapper_strip_leading_page_heading($about), 'technology publication') !== false,
    'page body copy stays after the duplicate heading is removed'
);

$contact = '<h1 class="wp-block-heading">Contact TechnoRapper</h1><p>Have a question.</p>';
tr_page_assert(
    strpos(technorapper_strip_leading_page_heading($contact), 'Contact TechnoRapper') === false,
    'leading Contact heading is removed from page content'
);

$quoted = technorapper_normalize_shortcode_quotes("<p>[wpforms id=\u{201D}137199\u{2033}]</p>");
tr_page_assert(
    strpos($quoted, '[wpforms id="137199"]') !== false,
    'curly quotes inside a WPForms shortcode are straightened'
);

$broken = '<p>Please use the form below.</p><p>[wpforms id="137199"]</p>';
$fixed = technorapper_replace_unrendered_form_shortcodes($broken);
tr_page_assert(strpos($fixed, '[wpforms') === false, 'unrendered WPForms shortcode is removed');
tr_page_assert(strpos($fixed, 'class="contact-form"') !== false, 'theme contact form replaces the missing shortcode');
tr_page_assert(technorapper_content_has_contact_form($fixed), 'replaced markup is detected as a contact form');

$markup = technorapper_contact_form_markup(array(
    'notice' => 'invalid',
    'values' => array(
        'name'    => '',
        'email'   => 'not-an-email',
        'topic'   => 'editorial',
        'message' => 'short',
    ),
));
tr_page_assert(strpos($markup, 'for="tr-contact-name"') !== false, 'name field has a visible label');
tr_page_assert(strpos($markup, 'autocomplete="email"') !== false, 'email field asks for email autocomplete');
tr_page_assert(strpos($markup, 'name="tr_company"') !== false, 'form includes a honeypot field');
tr_page_assert(strpos($markup, 'Send message') !== false, 'submit button uses an action label');
tr_page_assert(strpos($markup, 'role="alert"') !== false, 'invalid submissions announce an error');
tr_page_assert(substr_count($markup, '<h1') === 0, 'contact form does not introduce a second page heading');

echo "\n{$passes} passed, {$failures} failed\n";
exit($failures ? 1 : 0);
