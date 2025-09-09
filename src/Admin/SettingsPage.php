<?php
namespace AIS\Admin;

if (!defined('ABSPATH')) { exit; }

class SettingsPage {
    private string $option_key = 'aisw_options';

    public function register(): void {
        add_menu_page(
            __('AI Docs Search', 'ai-search-wp'),
            __('AI Docs Search', 'ai-search-wp'),
            'manage_options',
            'aisw-settings',
            [$this, 'render_page'],
            'dashicons-search',
            80
        );
    }

    public function register_settings(): void {
        register_setting($this->option_key, $this->option_key, [
            'sanitize_callback' => [$this, 'sanitize'],
        ]);

        add_settings_section('aisw_docs', __('Documentation', 'ai-search-wp'), function () {
            echo '<p>' . esc_html__('Configure crawl target and frequency.', 'ai-search-wp') . '</p>';
        }, $this->option_key);

        add_settings_field('docs_root_url', __('Docs Root URL', 'ai-search-wp'), function () {
            $o = $this->get_options();
            printf('<input type="url" name="%1$s[docs_root_url]" value="%2$s" class="regular-text" placeholder="https://..."/>', esc_attr($this->option_key), esc_attr($o['docs_root_url'] ?? ''));
        }, $this->option_key, 'aisw_docs');

        add_settings_field('crawl_frequency', __('Crawl Frequency', 'ai-search-wp'), function () {
            $o = $this->get_options();
            $val = $o['crawl_frequency'] ?? 'twicedaily';
            echo '<select name="' . esc_attr($this->option_key) . '[crawl_frequency]">';
            foreach ([
                'hourly' => __('Hourly', 'ai-search-wp'),
                'twicedaily' => __('Twice Daily', 'ai-search-wp'),
                'daily' => __('Daily', 'ai-search-wp'),
            ] as $k => $label) {
                printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($val, $k, false), esc_html($label));
            }
            echo '</select>';
        }, $this->option_key, 'aisw_docs');

        add_settings_section('aisw_ai', __('AI Settings', 'ai-search-wp'), function () {
            echo '<p>' . esc_html__('Configure OpenAI access.', 'ai-search-wp') . '</p>';
        }, $this->option_key);

        add_settings_field('openai_api_key', __('OpenAI API Key', 'ai-search-wp'), function () {
            $o = $this->get_options();
            printf('<input type="password" name="%1$s[openai_api_key]" value="%2$s" class="regular-text" autocomplete="off"/>', esc_attr($this->option_key), esc_attr($o['openai_api_key'] ?? ''));
        }, $this->option_key, 'aisw_ai');

        add_settings_field('openai_model', __('OpenAI Model', 'ai-search-wp'), function () {
            $o = $this->get_options();
            printf('<input type="text" name="%1$s[openai_model]" value="%2$s" class="regular-text" placeholder="gpt-4o-mini"/>', esc_attr($this->option_key), esc_attr($o['openai_model'] ?? 'gpt-4o-mini'));
        }, $this->option_key, 'aisw_ai');

        add_settings_section('aisw_slack', __('Slack Monitoring', 'ai-search-wp'), function () {
            echo '<p>' . esc_html__('Webhook for activity logs and alerts.', 'ai-search-wp') . '</p>';
        }, $this->option_key);

        add_settings_field('slack_webhook_url', __('Slack Webhook URL', 'ai-search-wp'), function () {
            $o = $this->get_options();
            printf('<input type="url" name="%1$s[slack_webhook_url]" value="%2$s" class="regular-text" placeholder="https://hooks.slack.com/..."/>', esc_attr($this->option_key), esc_attr($o['slack_webhook_url'] ?? ''));
        }, $this->option_key, 'aisw_slack');
    }

    public function sanitize(array $input): array {
        $out = $this->get_options();
        $out['docs_root_url'] = esc_url_raw($input['docs_root_url'] ?? '');
        $out['crawl_frequency'] = in_array($input['crawl_frequency'] ?? '', ['hourly','twicedaily','daily'], true)
            ? $input['crawl_frequency']
            : 'twicedaily';
        $out['openai_api_key'] = sanitize_text_field($input['openai_api_key'] ?? '');
        $out['openai_model'] = sanitize_text_field($input['openai_model'] ?? 'gpt-4o-mini');
        $out['slack_webhook_url'] = esc_url_raw($input['slack_webhook_url'] ?? '');

        // Reschedule on frequency change
        if (get_option('aisw_options')['crawl_frequency'] ?? '' !== $out['crawl_frequency']) {
            $timestamp = wp_next_scheduled('aisw_crawl_event');
            if ($timestamp) {
                wp_unschedule_event($timestamp, 'aisw_crawl_event');
            }
            wp_schedule_event(time() + 60, Installer::map_frequency($out['crawl_frequency']), 'aisw_crawl_event');
        }
        return $out;
    }

    public function render_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'ai-search-wp'));
        }
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('AI Docs Search', 'ai-search-wp') . '</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields($this->option_key);
        do_settings_sections($this->option_key);
        submit_button(__('Save Changes', 'ai-search-wp'));
        echo '</form>';

        echo '<hr/>';
        echo '<h2>' . esc_html__('Crawling', 'ai-search-wp') . '</h2>';
        echo '<p>' . esc_html__('Trigger a manual crawl of the configured docs root.', 'ai-search-wp') . '</p>';
        submit_button(__('Start Crawl Now', 'ai-search-wp'), 'secondary', 'aisw-start-crawl', false, [
            'id' => 'aisw-start-crawl',
            'onclick' => 'event.preventDefault();window.fetch("' . esc_url_raw(rest_url('ai-search-wp/v1/crawl')) . '", {method:"POST", headers: {"X-WP-Nonce": "' . esc_js(wp_create_nonce('wp_rest')) . '"}}).then(()=>alert("Crawl scheduled"));'
        ]);
        echo '</div>';
    }

    private function get_options(): array {
        $o = get_option($this->option_key, []);
        return is_array($o) ? $o : [];
    }
}

