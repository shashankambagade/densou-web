<?php
/**
 * WordPress Custom REST API Endpoint for WPML Translations
 * 
 * Add this code to your WordPress theme's functions.php file
 * or create a custom plugin with this code.
 * 
 * This creates an endpoint: /wp-json/myroutes/v1/translations/{page_id}?lang={lang}
 * 
 * Example: /wp-json/myroutes/v1/translations/123?lang=en
 * Returns: { "en": { "id": 123, "slug": "contact" }, "da": { "id": 456, "slug": "kontakt" } }
 */

// Register custom REST API route for translations
add_action('rest_api_init', function () {
    register_rest_route('myroutes/v1', '/translations/(?P<id>\d+)', array(
        'methods' => 'GET',
        'callback' => 'get_page_translations',
        'permission_callback' => '__return_true', // Public endpoint
        'args' => array(
            'id' => array(
                'validate_callback' => function ($param) {
                    return is_numeric($param);
                }
            ),
            'lang' => array(
                'default' => 'en',
            ),
        ),
    ));
});

/**
 * Get translations for a page/post
 */
function get_page_translations($request) {
    $page_id = $request['id'];
    $lang = $request->get_param('lang');
    
    // Check if WPML is active
    if (!function_exists('icl_object_id')) {
        return new WP_Error('wpml_not_active', 'WPML is not active', array('status' => 404));
    }
    
    // Get all languages
    $languages = apply_filters('wpml_active_languages', NULL);
    
    if (empty($languages)) {
        return new WP_Error('no_languages', 'No languages found', array('status' => 404));
    }
    
    $translations = array();
    
    // Get translations for each language
    foreach ($languages as $language_code => $language_data) {
        // Get the translated page ID
        $translated_id = apply_filters('wpml_object_id', $page_id, 'page', false, $language_code);
        
        if ($translated_id) {
            // Get the page/post object
            $post = get_post($translated_id);
            
            if ($post) {
                $translations[$language_code] = array(
                    'id' => $translated_id,
                    'slug' => $post->post_name,
                    'title' => $post->post_title,
                    'lang' => $language_code,
                );
            }
        }
    }
    
    if (empty($translations)) {
        return new WP_Error('no_translations', 'No translations found for this page', array('status' => 404));
    }
    
    return rest_ensure_response($translations);
}

/**
 * Alternative: Get translation by slug and language
 * Endpoint: /wp-json/myroutes/v1/translation-by-slug?slug=contact&lang=en&target_lang=da
 */
add_action('rest_api_init', function () {
    register_rest_route('myroutes/v1', '/translation-by-slug', array(
        'methods' => 'GET',
        'callback' => 'get_translation_by_slug',
        'permission_callback' => '__return_true',
        'args' => array(
            'slug' => array(
                'required' => true,
            ),
            'lang' => array(
                'required' => true,
                'default' => 'en',
            ),
            'target_lang' => array(
                'required' => true,
            ),
        ),
    ));
});

function get_translation_by_slug($request) {
    $slug = $request->get_param('slug');
    $lang = $request->get_param('lang');
    $target_lang = $request->get_param('target_lang');
    
    // Check if WPML is active
    if (!function_exists('icl_object_id')) {
        return new WP_Error('wpml_not_active', 'WPML is not active', array('status' => 404));
    }
    
    // Get the page in the source language
    $args = array(
        'name' => $slug,
        'post_type' => 'page',
        'post_status' => 'publish',
        'numberposts' => 1,
        'suppress_filters' => false, // Important for WPML
    );
    
    // Set WPML language context
    do_action('wpml_switch_language', $lang);
    $pages = get_posts($args);
    
    if (empty($pages)) {
        return new WP_Error('page_not_found', 'Page not found', array('status' => 404));
    }
    
    $page = $pages[0];
    $page_id = $page->ID;
    
    // Get the translated page ID
    $translated_id = apply_filters('wpml_object_id', $page_id, 'page', false, $target_lang);
    
    if (!$translated_id) {
        return new WP_Error('translation_not_found', 'Translation not found', array('status' => 404));
    }
    
    // Get the translated page
    do_action('wpml_switch_language', $target_lang);
    $translated_page = get_post($translated_id);
    
    if (!$translated_page) {
        return new WP_Error('translated_page_not_found', 'Translated page not found', array('status' => 404));
    }
    
    return rest_ensure_response(array(
        'id' => $translated_id,
        'slug' => $translated_page->post_name,
        'title' => $translated_page->post_title,
        'lang' => $target_lang,
    ));
}




