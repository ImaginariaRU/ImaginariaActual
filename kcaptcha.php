<?php

use AJUR\Template\KCaptcha;

require_once __DIR__ . '/vendor/autoload.php';

/*if (isset( $_REQUEST[ 'sid' ] )) { session_id( $_REQUEST[ 'sid' ] ); }
session_start();*/

/*$captcha = new KCaptcha([
    'width' => 120,
    'height' => 60,
    'fluctuation_amplitude' => 4,
    'no_spaces' => false,
    'show_credits' => false,
    'length' => random_int(5, 6),
    'white_noise_density' => 1 / 8,
    'black_noise_density' => 1 / 30,
]);

$captcha->display();

$name
    = array_key_exists("type", $_REQUEST) && strlen($_REQUEST["type"]) > 0
    ? "captcha_keystring_{$_REQUEST["type"]}"
    : 'captcha_keystring';
$_SESSION[$name] = $captcha->getKeyString();*/

foreach ($_REQUEST as $key => $value) {
    if (preg_match("/^.{5,100}$/",(string)$value)) {
        @session_name($key);
        session_start();
        break;
    }
}

$captcha = new KCaptcha([
    'width' => 120,
    'height' => 60,
    'fluctuation_amplitude' => 4,
    'no_spaces' => false,
    'show_credits' => false,
    'length' => 4,
    'white_noise_density' => 1 / 8,
    'black_noise_density' => 1 / 30,
]);

$captcha->display();

$_SESSION['captcha_keystring'] = $captcha->getKeyString();

