<?php
/**
 * Plugin Name: Customer Reviews Showcase
 * Description: پست‌تایپ نظرات مشتری.
 * Version: 1.0.0
 * Author: Maryam
 * Text Domain: customer-reviews
 */

if (!defined('ABSPATH')) {
    exit; // امنیت: عدم دسترسی مستقیم
}

// Constants
define('CRP_PLUGIN_FILE', __FILE__);
define('CRP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CRP_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load textdomain
add_action('plugins_loaded', function () {
    load_plugin_textdomain('customer-reviews', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

// Image sizes for consistent cropping
function crp_add_image_sizes() {
    add_image_size('crp-customer-photo', 282, 315, true); // main photo exact box
    add_image_size('crp-thumb', 96, 96, true);            // circular thumbs (CSS rounds)
    add_image_size('crp-logo', 96, 40, true);             // company logo
}
add_action('after_setup_theme', 'crp_add_image_sizes');

// Register Custom Post Type
function crp_register_customer_review_cpt() {
    $labels = [
        'name'                  => __('نظرات مشتری', 'customer-reviews'),
        'singular_name'         => __('نظر مشتری', 'customer-reviews'),
        'menu_name'             => __('نظرات مشتری', 'customer-reviews'),
        'name_admin_bar'        => __('نظر مشتری', 'customer-reviews'),
        'add_new'               => __('افزودن نظر', 'customer-reviews'),
        'add_new_item'          => __('افزودن نظر جدید', 'customer-reviews'),
        'new_item'              => __('نظر جدید', 'customer-reviews'),
        'edit_item'             => __('ویرایش نظر', 'customer-reviews'),
        'view_item'             => __('مشاهده نظر', 'customer-reviews'),
        'all_items'             => __('همه نظرات', 'customer-reviews'),
        'search_items'          => __('جستجوی نظرات', 'customer-reviews'),
        'not_found'             => __('یافت نشد', 'customer-reviews'),
        'not_found_in_trash'    => __('در زباله‌دان یافت نشد', 'customer-reviews'),
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'show_in_rest'       => true,
        'has_archive'        => false,
        'rewrite'            => ['slug' => 'customer-review'],
        'menu_icon'          => 'dashicons-testimonial',
        'supports'           => ['title', 'editor', 'thumbnail'], // thumbnail = عکس مشتری
        'capability_type'    => 'post',
        'map_meta_cap'       => true,
    ];

    register_post_type('customer_review', $args);
}
add_action('init', 'crp_register_customer_review_cpt');

// Activation/Deactivation
function crp_activate() {
    crp_register_customer_review_cpt();
    flush_rewrite_rules();
}
function crp_deactivate() {
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'crp_activate');
register_deactivation_hook(__FILE__, 'crp_deactivate');

// Meta Box for extra fields: first_name, last_name, position, company_logo_id
function crp_add_meta_boxes() {
    add_meta_box(
        'crp_customer_review_details',
        __('جزئیات مشتری', 'customer-reviews'),
        'crp_render_details_metabox',
        'customer_review',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'crp_add_meta_boxes');

function crp_render_details_metabox($post) {
    wp_nonce_field('crp_save_details', 'crp_details_nonce');

    $first_name = get_post_meta($post->ID, '_crp_first_name', true);
    $last_name = get_post_meta($post->ID, '_crp_last_name', true);
    $position = get_post_meta($post->ID, '_crp_position', true);
    $company_logo_id = (int) get_post_meta($post->ID, '_crp_company_logo_id', true);
    $company_logo_url = $company_logo_id ? wp_get_attachment_image_url($company_logo_id, 'crp-logo') : '';

    ?>

    <div class="crp-field">
        <label for="crp_first_name"><?php echo esc_html__('نام', 'customer-reviews'); ?></label>
        <input type="text" id="crp_first_name" name="crp_first_name" class="regular-text" value="<?php echo esc_attr((string) $first_name); ?>">
    </div>

    <div class="crp-field">
        <label for="crp_last_name"><?php echo esc_html__('نام خانوادگی', 'customer-reviews'); ?></label>
        <input type="text" id="crp_last_name" name="crp_last_name" class="regular-text" value="<?php echo esc_attr((string) $last_name); ?>">
    </div>

    <div class="crp-field">
        <label for="crp_position"><?php echo esc_html__('سمت سازمانی', 'customer-reviews'); ?></label>
        <input type="text" id="crp_position" name="crp_position" class="regular-text" value="<?php echo esc_attr((string) $position); ?>">
    </div>

    <div class="crp-field">
        <label><?php echo esc_html__('لوگوی شرکت', 'customer-reviews'); ?></label>
        <div class="crp-media-wrapper">
            <input type="hidden" id="crp_company_logo_id" name="crp_company_logo_id" value="<?php echo esc_attr((string) $company_logo_id); ?>">
            <img id="crp_company_logo_preview" src="<?php echo esc_url($company_logo_url); ?>" alt="" <?php echo $company_logo_url ? '' : 'style="display:none;"'; ?>>
            <button type="button" class="button" id="crp_select_logo"><?php echo esc_html__('انتخاب/تغییر لوگو', 'customer-reviews'); ?></button>
            <button type="button" class="button" id="crp_remove_logo"><?php echo esc_html__('حذف', 'customer-reviews'); ?></button>
        </div>
        <p class="description"><?php echo esc_html__('برای «عکس مشتری» از تصویر شاخص استفاده کنید.', 'customer-reviews'); ?></p>
    </div>
    <?php
}

function crp_enqueue_admin_assets($hook) {
    global $post;
    if (($hook === 'post-new.php' || $hook === 'post.php') && isset($post) && $post->post_type === 'customer_review') {
        wp_enqueue_media();
        wp_enqueue_script(
            'crp-admin',
            CRP_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            '1.0.0',
            true
        );
    }
}
add_action('admin_enqueue_scripts', 'crp_enqueue_admin_assets');

function crp_save_details_meta($post_id) {
    if (!isset($_POST['crp_details_nonce']) || !wp_verify_nonce((string) $_POST['crp_details_nonce'], 'crp_save_details')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $first_name = isset($_POST['crp_first_name']) ? sanitize_text_field((string) $_POST['crp_first_name']) : '';
    $last_name = isset($_POST['crp_last_name']) ? sanitize_text_field((string) $_POST['crp_last_name']) : '';
    $position = isset($_POST['crp_position']) ? sanitize_text_field((string) $_POST['crp_position']) : '';
    $company_logo_id = isset($_POST['crp_company_logo_id']) ? absint((string) $_POST['crp_company_logo_id']) : 0;

    update_post_meta($post_id, '_crp_first_name', $first_name);
    update_post_meta($post_id, '_crp_last_name', $last_name);
    update_post_meta($post_id, '_crp_position', $position);
    if ($company_logo_id > 0) {
        update_post_meta($post_id, '_crp_company_logo_id', $company_logo_id);
    } else {
        delete_post_meta($post_id, '_crp_company_logo_id');
    }
}
add_action('save_post_customer_review', 'crp_save_details_meta');

// Shortcode to render reviews block: [customer_reviews]
function crp_register_assets() {
    wp_register_style('crp-styles', CRP_PLUGIN_URL . 'assets/css/styles.css', [], '1.0.0');
    wp_register_script('crp-frontend', CRP_PLUGIN_URL . 'assets/js/frontend.js', [], '1.0.0', true);
}
add_action('wp_enqueue_scripts', 'crp_register_assets');

function crp_render_reviews_shortcode($atts) {
    $atts = shortcode_atts([
        'count' => 6,
        'bg'    => '', // optional background image URL
    ], $atts, 'customer_reviews');

    $query = new WP_Query([
        'post_type'      => 'customer_review',
        'posts_per_page' => (int) $atts['count'],
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'post_status'    => 'publish',
    ]);

    if (!$query->have_posts()) {
        return '';
    }

    wp_enqueue_style('crp-styles');
    wp_enqueue_script('crp-frontend');

    $reviews = [];
    while ($query->have_posts()) {
        $query->the_post();
        $post_id = get_the_ID();
        $first_name = (string) get_post_meta($post_id, '_crp_first_name', true);
        $last_name = (string) get_post_meta($post_id, '_crp_last_name', true);
        $position = (string) get_post_meta($post_id, '_crp_position', true);
        $company_logo_id = (int) get_post_meta($post_id, '_crp_company_logo_id', true);
        $company_logo_url = $company_logo_id ? wp_get_attachment_image_url($company_logo_id, 'crp-logo') : '';
        $thumb_id = get_post_thumbnail_id($post_id);
        $photo_large = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'crp-customer-photo') : '';
        $photo_thumb = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'crp-thumb') : '';
        $content = apply_filters('the_content', get_the_content(null, false, $post_id));

        $reviews[] = [
            'id' => $post_id,
            'name' => trim($first_name . ' ' . $last_name),
            'position' => $position,
            'company_logo' => $company_logo_url ?: '',
            'thumb' => $photo_thumb ?: '',
            'photo' => $photo_large ?: '',
            'content' => $content,
        ];
    }
    wp_reset_postdata();

    $instance_id = 'crp_' . wp_generate_uuid4();

    $left = array_slice($reviews, 0, 3);
    $right = array_slice($reviews, 3, 3);

    $section_middle_style = '';
    if (!empty($atts['bg'])) {
        $bg_url = esc_url($atts['bg']);
        if ($bg_url) {
            $section_middle_style = ' style="background-image:url(' . $bg_url . ');"';
        }
    }

    ob_start();
    ?>
    <div class="crp-wrapper" id="<?php echo esc_attr($instance_id); ?>">
        
        <div class="section-right">
            <?php foreach ($right as $i => $review): ?>
                <img class="customer-<?php echo (int) ($i + 4); ?>-picture crp-thumb"
                     src="<?php echo esc_url($review['thumb']); ?>"
                     alt="<?php echo esc_attr($review['name']); ?>"
                     data-name="<?php echo esc_attr($review['name']); ?>"
                     data-position="<?php echo esc_attr($review['position']); ?>"
                     data-logo="<?php echo esc_url($review['company_logo']); ?>"
                     data-photo="<?php echo esc_url($review['photo']); ?>"
                     data-content="<?php echo esc_attr(wp_kses_post($review['content'])); ?>"
                >
            <?php endforeach; ?>
        </div>
        <div class="section-middle"<?php echo $section_middle_style; ?>>
            <div class="comment-box">
                <div class="comment-photo-wrapper">
                    <img class="current-customer-picture" src="" alt="main-customer-picture">
                </div>
                <div class="comment-content-wrapper">
                    <div class="comment-content-centeral">
                        <div class="customer-information">
                            <div class="title-customer-information">
                                <span class="customer-name"></span>
                                <span class="customer-position"></span>
                            </div>
                            <img class="customer-logo" src="" alt="customer-logo">
                        </div>
                        <div class="main-comment-content">
                            <p></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="section-left">
            <?php foreach ($left as $index => $review): ?>
                <img class="customer-<?php echo (int) ($index + 1); ?>-picture crp-thumb"
                     src="<?php echo esc_url($review['thumb']); ?>"
                     alt="<?php echo esc_attr($review['name']); ?>"
                     data-name="<?php echo esc_attr($review['name']); ?>"
                     data-position="<?php echo esc_attr($review['position']); ?>"
                     data-logo="<?php echo esc_url($review['company_logo']); ?>"
                     data-photo="<?php echo esc_url($review['photo']); ?>"
                     data-content="<?php echo esc_attr(wp_kses_post($review['content'])); ?>"
                >
            <?php endforeach; ?>
        </div>
        
    </div>
    <script>
        window.addEventListener('DOMContentLoaded', function() {
            if (window && window.CRP && typeof window.CRP.init === 'function') {
                window.CRP.init('<?php echo esc_js($instance_id); ?>');
            }
        });
    </script>
    <?php

    return (string) ob_get_clean();
}
add_shortcode('customer_reviews', 'crp_render_reviews_shortcode');
