<?php
namespace AIS\Slack;

if (!defined('ABSPATH')) { exit; }

class Notifier {
    public static function maybe_log_search(string $query, array $result, int $latencyMs): void {
        $opts = get_option('aisw_options', []);
        $webhook = $opts['slack_webhook_url'] ?? '';
        if (!$webhook) { return; }
        $mode = $result['mode'] ?? 'basic';
        $count = isset($result['results']) && is_array($result['results']) ? count($result['results']) : 0;
        $payload = [
            'text' => sprintf('AI Search (%s): "%s" — %d results in %d ms', $mode, $query, $count, $latencyMs),
        ];
        wp_remote_post($webhook, [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($payload),
            'timeout' => 5,
        ]);
    }
}

