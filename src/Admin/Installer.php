<?php
namespace AIS\Admin;

use wpdb;

if (!defined('ABSPATH')) { exit; }

class Installer {
    public static function activate(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset_collate = $wpdb->get_charset_collate();

        $docs = $wpdb->prefix . 'aisw_docs';
        $logs = $wpdb->prefix . 'aisw_search_logs';
        $settings = $wpdb->prefix . 'aisw_settings';
        $limits = $wpdb->prefix . 'aisw_rate_limits';
        $chunks = $wpdb->prefix . 'aisw_doc_chunks';

        $sql = [];
        $sql[] = "CREATE TABLE $docs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            url TEXT NOT NULL,
            url_hash CHAR(64) NOT NULL,
            title TEXT NULL,
            summary MEDIUMTEXT NULL,
            content LONGTEXT NULL,
            metadata LONGTEXT NULL,
            last_crawled DATETIME NULL,
            content_hash CHAR(64) NULL,
            PRIMARY KEY (id),
            UNIQUE KEY url_hash (url_hash)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE $chunks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            doc_id BIGINT UNSIGNED NOT NULL,
            chunk_index INT UNSIGNED NOT NULL,
            content MEDIUMTEXT NOT NULL,
            relevance_score DECIMAL(6,3) NULL,
            PRIMARY KEY (id),
            KEY doc_idx (doc_id)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE $logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            query_text TEXT NOT NULL,
            mode VARCHAR(10) NOT NULL,
            result_count INT UNSIGNED NOT NULL DEFAULT 0,
            response_summary MEDIUMTEXT NULL,
            sources LONGTEXT NULL,
            user_key VARCHAR(64) NULL,
            ip VARCHAR(64) NULL,
            created_at DATETIME NOT NULL,
            latency_ms INT UNSIGNED NULL,
            PRIMARY KEY (id),
            KEY created_at (created_at)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE $settings (
            option_key VARCHAR(191) NOT NULL,
            option_value LONGTEXT NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (option_key)
        ) $charset_collate;";

        $sql[] = "CREATE TABLE $limits (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            scope_type VARCHAR(16) NOT NULL,
            scope_key VARCHAR(191) NOT NULL,
            window_start DATETIME NOT NULL,
            request_count INT UNSIGNED NOT NULL DEFAULT 0,
            last_request DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY scope (scope_type, scope_key)
        ) $charset_collate;";

        foreach ($sql as $statement) {
            dbDelta($statement);
        }

        // Default options
        $opts = get_option('aisw_options', []);
        $opts = wp_parse_args($opts, [
            'docs_root_url' => 'https://xcloud.host/docs/',
            'crawl_frequency' => 'hourly',
            'openai_api_key' => '',
            'openai_model' => 'gpt-4o-mini',
            'slack_webhook_url' => '',
        ]);
        update_option('aisw_options', $opts);

        if (!wp_next_scheduled('aisw_crawl_event')) {
            wp_schedule_event(time() + 60, self::map_frequency($opts['crawl_frequency']), 'aisw_crawl_event');
        }
    }

    public static function deactivate(): void {
        $timestamp = wp_next_scheduled('aisw_crawl_event');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'aisw_crawl_event');
        }
    }

    public static function map_frequency(string $freq): string {
        $allowed = ['hourly', 'twicedaily', 'daily'];
        return in_array($freq, $allowed, true) ? $freq : 'twicedaily';
    }
}

