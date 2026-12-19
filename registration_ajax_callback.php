<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/autoload.php';

$dictionary = @include __DIR__ . '/templates/language/russian.php';
$config_global = @include __DIR__ . '/config/config.php';
$config_local = @include __DIR__ . '/config/config.local.php';

if (!is_array($dictionary)) {
    $dictionary = [];
}
if (!is_array($config_global)) {
    $config_global = [];
}
if (!is_array($config_local)) {
    $config_local = [];
}

$responseCode = '0';
$RespData = json_decode((string)file_get_contents('php://input'), true);

// Отдельная сессия только для капчи регистрации, чтобы не зависеть от LS-сессии.
session_name('REGCAPTCHA');
$sSessionId = is_array($RespData) && isset($RespData['sid']) && is_string($RespData['sid'])
    ? $RespData['sid']
    : '';
if ($sSessionId !== '' && preg_match('/^[a-zA-Z0-9,-]{1,40}$/', $sSessionId)) {
    session_id($sSessionId);
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function param_string($data, string $key): string
{
    if (!is_array($data) || !isset($data[$key]) || !is_scalar($data[$key])) {
        return '';
    }

    return trim((string)$data[$key]);
}

function get_client_ip(): string
{
    $sIp = $_SERVER['REMOTE_ADDR'] ?? '';

    return filter_var($sIp, FILTER_VALIDATE_IP) ? $sIp : '0.0.0.0';
}

function log_registration(string $sMessage): void
{
    $sLogDir = __DIR__ . '/logs';
    if (!is_dir($sLogDir)) {
        @mkdir($sLogDir, 0775, true);
    }
    @file_put_contents(
        $sLogDir . '/registration.log',
        '[' . date('Y-m-d H:i:s') . '] ' . $sMessage . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

function check_captcha_session(string $sCaptcha): bool
{
    $sCaptcha = strtolower(trim($sCaptcha));
    $sExpected = strtolower((string)($_SESSION['captcha_keystring'] ?? ''));

    unset($_SESSION['captcha_keystring']);

    if ($sExpected === '' || $sCaptcha === '') {
        return false;
    }
    if (strlen($sCaptcha) < 6 || strlen($sCaptcha) > 8) {
        return false;
    }

    return hash_equals($sExpected, $sCaptcha);
}

function checkParam(string $sParam, int $iMin = 6, int $iMax = 255): bool
{
    $iLength = mb_strlen($sParam, 'UTF-8');

    return $iLength >= $iMin && $iLength <= $iMax;
}

function create_user(string $login, string $email, string $password): string
{
    global $dictionary, $config_global, $config_local;

    $dbConfig = $config_local['db']['params'] ?? $config_global['db']['params'] ?? [];
    $tableUser = str_replace(
        '___db.table.prefix___',
        $config_local['db']['table']['prefix'] ?? $config_global['db']['table']['prefix'] ?? 'ls_',
        $config_global['db']['table']['user'] ?? '___db.table.prefix___user'
    );
    $tableBlog = str_replace(
        '___db.table.prefix___',
        $config_local['db']['table']['prefix'] ?? $config_global['db']['table']['prefix'] ?? 'ls_',
        $config_global['db']['table']['blog'] ?? '___db.table.prefix___blog'
    );

    $dsl = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8',
        $dbConfig['host'] ?? 'localhost',
        $dbConfig['port'] ?? 3306,
        $dbConfig['dbname'] ?? ''
    );

    try {
        $dbh = new PDO($dsl, $dbConfig['user'] ?? '', $dbConfig['pass'] ?? '');
        $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $dbh->exec('SET NAMES utf8 COLLATE utf8_general_ci');
    } catch (Throwable $e) {
        log_registration('DB connect error: ' . $e->getMessage());
        return 'not_ok';
    }

    try {
        if (!email_domain_allowed($dbh, $email, $config_global, $config_local)) {
            return 'err_email_domain';
        }

        if (!empty(checkUserExist($dbh, $tableUser, $login, $email))) {
            return 'err_login_mail';
        }

        $sIp = get_client_ip();
        if (!check_ip_rate($dbh, $tableUser, $sIp)) {
            return 'err_limit';
        }

        $sActivateKey = md5(bin2hex(random_bytes(16)) . time() . $login);

        $uid = addUser($dbh, $tableUser, $login, $email, $password, $sActivateKey, $sIp);
        if (!$uid) {
            return 'not_ok';
        }

        addBlog($dbh, $tableBlog, $uid, $login);

        if (!send_activation_email($email, $login, $sActivateKey, $config_global, $config_local)) {
            log_registration("Activation email failed for {$login} <{$email}>");
        }

        log_registration("Registered inactive user {$login} <{$email}> from {$sIp}");

        return 'ok';
    } catch (Throwable $e) {
        log_registration('Registration error: ' . $e->getMessage());
        return 'not_ok';
    }
}

function email_domain_allowed(PDO $pdo, string $email, array $configGlobal, array $configLocal): bool
{
    $sEmail = trim($email);
    $iAt = strrpos($sEmail, '@');
    if ($iAt === false) {
        return false;
    }
    $sDomain = strtolower(rtrim(substr($sEmail, $iAt + 1), '.'));
    if ($sDomain === '') {
        return false;
    }

    $sPrefix = $configLocal['db']['table']['prefix'] ?? $configGlobal['db']['table']['prefix'] ?? 'ls_';
    $sTable = str_replace(
        '___db.table.prefix___',
        $sPrefix,
        $configGlobal['db']['table']['admin_emails'] ?? '___db.table.prefix___admin_emails'
    );

    $aAllowed = [];
    $aDenied = [];
    $aRows = $pdo->query("SELECT domain, is_allowed FROM {$sTable}")->fetchAll();
    foreach ($aRows as $aRow) {
        $sRuleDomain = strtolower(trim((string)$aRow['domain']));
        if ($sRuleDomain === '') {
            continue;
        }
        if ((int)$aRow['is_allowed'] === 1) {
            $aAllowed[$sRuleDomain] = true;
        } else {
            $aDenied[$sRuleDomain] = true;
        }
    }

    $aParts = explode('.', $sDomain);
    while (count($aParts) >= 2) {
        $sCandidate = implode('.', $aParts);
        if (isset($aDenied[$sCandidate])) {
            return false;
        }
        if (isset($aAllowed[$sCandidate])) {
            return true;
        }
        array_shift($aParts);
    }

    if (array_key_exists('general', $configLocal) && isset($configLocal['general']['reg'])
        && array_key_exists('open', $configLocal['general']['reg'])) {
        return (bool)$configLocal['general']['reg']['open'];
    }
    if (array_key_exists('general', $configGlobal) && isset($configGlobal['general']['reg'])
        && array_key_exists('open', $configGlobal['general']['reg'])) {
        return (bool)$configGlobal['general']['reg']['open'];
    }
    return false;
}

function checkUserExist(PDO $pdo, string $tableUser, string $login, string $email): array
{
    $sql = "SELECT user_id, user_login, user_mail
            FROM {$tableUser}
            WHERE user_login = :user_login OR user_mail = :user_mail
            LIMIT 1";
    $sth = $pdo->prepare($sql);
    $sth->execute([
        'user_login' => $login,
        'user_mail' => $email,
    ]);

    return $sth->fetchAll();
}

function check_ip_rate(PDO $pdo, string $tableUser, string $ip): bool
{
    $sql = "SELECT COUNT(*) AS cnt
            FROM {$tableUser}
            WHERE user_ip_register = :ip
              AND user_date_register > (NOW() - INTERVAL 1 HOUR)";
    $sth = $pdo->prepare($sql);
    $sth->execute(['ip' => $ip]);
    $row = $sth->fetch();

    return ((int)($row['cnt'] ?? 0)) < 5;
}

function addBlog(PDO $pdo, string $tableBlog, $userOwnerId, string $login): bool
{
    global $dictionary;

    $sql = "
INSERT INTO {$tableBlog}
    SET user_owner_id = :user_owner_id,
        blog_title = :blog_title,
        blog_description = :blog_description,
        blog_type = 'personal',
        blog_date_add = NOW(),
        blog_limit_rating_topic = -1000,
        blog_url = :blog_url,
        blog_avatar = :blog_avatar
";
    $data = [
        'user_owner_id' => $userOwnerId,
        'blog_title' => ($dictionary['blogs_personal_title'] ?? 'Блог им.') . ' ' . $login,
        'blog_description' => $dictionary['blogs_personal_description'] ?? '',
        'blog_url' => null,
        'blog_avatar' => null,
    ];

    $sth = $pdo->prepare($sql);

    return $sth->execute($data);
}

function addUser(
    PDO $pdo,
    string $tableUser,
    string $login,
    string $email,
    string $password,
    string $activateKey,
    string $ip
) {
    $sql = "
INSERT INTO {$tableUser}
    SET user_login = :user_login,
        user_password = :user_password,
        user_mail = :user_mail,
        user_date_register = NOW(),
        user_ip_register = :user_ip_register,
        user_activate = 0,
        user_activate_key = :user_activate_key
";
    $data = [
        'user_login' => $login,
        // LS-логин пока сравнивает md5; после миграции пароля это надо будет заменить.
        'user_password' => md5($password),
        'user_mail' => $email,
        'user_ip_register' => $ip,
        'user_activate_key' => $activateKey,
    ];

    $sth = $pdo->prepare($sql);
    $sth->execute($data);

    return $pdo->lastInsertId();
}

function send_activation_email(
    string $email,
    string $login,
    string $activateKey,
    array $configGlobal,
    array $configLocal
): bool {
    $mailConfig = array_replace_recursive(
        is_array($configGlobal['sys']['mail'] ?? null) ? $configGlobal['sys']['mail'] : [],
        is_array($configLocal['sys']['mail'] ?? null) ? $configLocal['sys']['mail'] : []
    );

    $webRoot = $configLocal['path']['root']['web']
        ?? $configGlobal['path']['root']['web']
        ?? '';
    if (!$webRoot) {
        $webRoot = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    $activateUrl = rtrim($webRoot, '/') . '/registration/activate/' . rawurlencode($activateKey) . '/';
    $fromEmail = $mailConfig['from_email'] ?? 'noreply@localhost';
    $fromName = $mailConfig['from_name'] ?? 'Имажинария';

    try {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';

        $mailType = $mailConfig['type'] ?? 'mail';
        if ($mailType === 'smtp') {
            $mail->isSMTP();
            $mail->Host = $mailConfig['smtp']['host'] ?? 'localhost';
            $mail->Port = (int)($mailConfig['smtp']['port'] ?? 25);
            $mail->SMTPAuth = (bool)($mailConfig['smtp']['auth'] ?? false);
            $mail->Username = $mailConfig['smtp']['user'] ?? '';
            $mail->Password = $mailConfig['smtp']['password'] ?? '';
            $mail->SMTPSecure = $mailConfig['smtp']['secure'] ?? '';
        } elseif ($mailType === 'sendmail') {
            $mail->isSendmail();
        } else {
            $mail->isMail();
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $login);
        $mail->isHTML(true);
        $mail->Subject = 'Регистрация на Имажинарии';
        $mail->Body = 'Здравствуйте, ' . htmlspecialchars($login, ENT_QUOTES, 'UTF-8') . '!<br><br>'
            . 'Вы зарегистрировались на сайте Имажинария.<br><br>'
            . 'Для активации аккаунта перейдите по ссылке:<br>'
            . '<a href="' . htmlspecialchars($activateUrl, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($activateUrl, ENT_QUOTES, 'UTF-8') . '</a><br><br>'
            . 'Если вы не регистрировались — просто проигнорируйте это письмо.';
        $mail->AltBody = "Для активации аккаунта перейдите по ссылке:\n" . $activateUrl;

        return $mail->send();
    } catch (Throwable $e) {
        log_registration('Mail error: ' . $e->getMessage());
        return false;
    }
}

if (!is_array($RespData) || ($RespData['stat'] ?? null) !== 'add') {
    echo $responseCode;
    exit;
}

$sCaptcha = param_string($RespData, 'captcha');
$sLogin = param_string($RespData, 'login');
$sEmail = param_string($RespData, 'email');
$sPassword = param_string($RespData, 'pass');

if (!check_captcha_session($sCaptcha)) {
    echo 'err_cap';
    exit;
}
if (!checkParam($sLogin, 6, 30) || !preg_match('/^[A-Za-z0-9_]+$/', $sLogin)) {
    echo 'err_login';
    exit;
}
if (!filter_var($sEmail, FILTER_VALIDATE_EMAIL) || !checkParam($sEmail, 6, 50)) {
    echo 'err_email';
    exit;
}
if (!checkParam($sPassword, 6, 65)) {
    echo 'err_pass';
    exit;
}

echo create_user($sLogin, $sEmail, $sPassword);
