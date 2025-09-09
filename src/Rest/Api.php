<?php
namespace AIS\Rest;

use AIS\Search\SearchService;
use AIS\Crawler\Crawler;
use AIS\Slack\Notifier;

if (!defined('ABSPATH')) { exit; }

class Api {
    public function register_routes(): void {
        register_rest_route('ai-search-wp/v1', '/search', [
            'methods' => 'GET',
            'callback' => [$this, 'search'],
            'permission_callback' => '__return_true',
            'args' => [
                'q' => [ 'required' => true, 'type' => 'string' ],
                'mode' => [ 'required' => false, 'type' => 'string' ],
            ],
        ]);

        register_rest_route('ai-search-wp/v1', '/crawl', [
            'methods' => 'POST',
            'callback' => [$this, 'crawl'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
        ]);

        register_rest_route('ai-search-wp/v1', '/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'stats'],
            'permission_callback' => function () { return current_user_can('manage_options'); },
        ]);
    }

    public function search(\WP_REST_Request $req) {
        $q = sanitize_text_field((string)$req->get_param('q'));
        $mode = $req->get_param('mode');
        $service = new SearchService();
        $t0 = microtime(true);
        $result = $service->search($q, $mode);
        $ms = (int) round(1000 * (microtime(true) - $t0));

        Notifier::maybe_log_search($q, $result, $ms);
        return rest_ensure_response($result);
    }

    public function crawl(\WP_REST_Request $req) {
        // Schedule an immediate crawl run
        as_schedule_single_action_if_available(time() + 1, 'aisw_crawl_event');
        if (!wp_next_scheduled('aisw_crawl_event')) {
            do_action('aisw_crawl_event');
        }
        return rest_ensure_response(['status' => 'scheduled']);
    }

    public function stats(\WP_REST_Request $req) {
        global $wpdb;
        $count = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . $wpdb->prefix . 'aisw_docs');
        $last = get_option('aisw_last_crawl') ?: null;
        return rest_ensure_response([
            'documents' => $count,
            'last_crawl' => $last,
        ]);
    }
}

if (!function_exists('as_schedule_single_action_if_available')) {
    function as_schedule_single_action_if_available($timestamp, $hook) {
        if (function_exists('as_schedule_single_action')) {
            \as_schedule_single_action($timestamp, $hook);
        } else {
            wp_schedule_single_event($timestamp, $hook);
        }
    }
}

