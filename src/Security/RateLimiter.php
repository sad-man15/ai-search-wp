<?php
namespace AIS\Security;

if (!defined('ABSPATH')) { exit; }

class RateLimiter {
    public static function allow(string $scope, string $key, int $maxPerMinute = 60): bool {
        $transient = 'aisw_rl_' . md5($scope . '|' . $key);
        $count = (int) get_transient($transient);
        if ($count >= $maxPerMinute) {
            return false;
        }
        set_transient($transient, $count + 1, MINUTE_IN_SECONDS);
        return true;
    }
}

