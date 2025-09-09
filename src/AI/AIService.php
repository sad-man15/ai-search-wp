<?php
namespace AIS\AI;

if (!defined('ABSPATH')) { exit; }

class AIService {
    public function answer(string $query, array $basicResults): array {
        // Grounded answer stub; in production, call OpenAI with top passages
        $disclaimer = __('AI responses are based only on indexed documentation and may be incomplete.', 'ai-search-wp');
        $summary = sprintf(__('Query: %s', 'ai-search-wp'), esc_html($query));
        $sources = array_slice(array_map(function ($r) {
            return [ 'title' => $r['title'], 'url' => $r['url'] ];
        }, $basicResults), 0, 5);

        return [
            'summary' => $summary,
            'sources' => $sources,
            'results' => $basicResults,
            'disclaimer' => $disclaimer,
        ];
    }
}

