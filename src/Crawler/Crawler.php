<?php
namespace AIS\Crawler;

if (!defined('ABSPATH')) { exit; }

class Crawler {
    public function run(): void {
        $opts = get_option('aisw_options', []);
        $root = $opts['docs_root_url'] ?? '';
        if (!$root) { return; }

        // Minimal placeholder: record last crawl; a full crawler should discover links, fetch, parse, and store.
        update_option('aisw_last_crawl', current_time('mysql'));
        do_action('aisw_crawl_completed', [
            'root' => $root,
            'pages_indexed' => 0,
        ]);
    }
}

