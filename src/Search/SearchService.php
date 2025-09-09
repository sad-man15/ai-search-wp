<?php
namespace AIS\Search;

use AIS\AI\AIService;

if (!defined('ABSPATH')) { exit; }

class SearchService {
    public function search(string $query, ?string $mode = 'auto'): array {
        $query = trim($query);
        if ($query === '') {
            return ['mode' => 'basic', 'results' => [], 'disclaimer' => ''];
        }
        $opts = get_option('aisw_options', []);
        $has_ai = !empty($opts['openai_api_key']);
        $selected = ($mode === 'ai' || ($mode === 'auto' && $has_ai)) ? 'ai' : 'basic';

        $basic = $this->basicSearch($query, 10);
        if ($selected === 'basic' || !$has_ai) {
            return [
                'mode' => 'basic',
                'results' => $basic,
                'disclaimer' => '',
            ];
        }

        $ai = (new AIService())->answer($query, $basic);
        return $ai + [ 'mode' => 'ai' ];
    }

    private function basicSearch(string $query, int $limit = 10): array {
        global $wpdb;
        $table = $wpdb->prefix . 'aisw_docs';
        $like = '%' . $wpdb->esc_like($query) . '%';
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, url, title, summary FROM $table WHERE title LIKE %s OR content LIKE %s ORDER BY id DESC LIMIT %d",
            $like, $like, $limit
        ), ARRAY_A) ?: [];
        return array_map(function ($r) {
            return [
                'id' => (int)$r['id'],
                'url' => $r['url'],
                'title' => $r['title'],
                'summary' => $r['summary'],
            ];
        }, $rows);
    }
}

