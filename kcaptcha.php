<?php

use AJUR\Template\KCaptcha;

require_once __DIR__ . '/vendor/autoload.php';

foreach ($_REQUEST as $key => $value) {
    if (!in_array($key, ['REGCAPTCHA', 'PHPSESSID'], true)) {
        continue;
    }
    $sSessionId = (string)$value;
    if (preg_match('/^[a-zA-Z0-9,-]{1,40}$/', $sSessionId)) {
        @session_name($key);
        session_id($sSessionId);
        session_start();
        break;
    }
}

$captcha = new KCaptcha([
    'width' => 200,
    'height' => 60,
    'fluctuation_amplitude' => 4,
    'no_spaces' => false,
    'show_credits' => false,
    'length' => random_int(6, 8),
    'white_noise_density' => 1 / 8,
    'black_noise_density' => 1 / 30,
]);

$captcha->display();

$_SESSION['captcha_keystring'] = $captcha->getKeyString();

