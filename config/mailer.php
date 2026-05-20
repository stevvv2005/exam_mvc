<?php
declare(strict_types=1);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', getenv('SMTP_USER') ?: 'TON_EMAIL@gmail.com');
define('SMTP_PASS', getenv('SMTP_PASS') ?: 'TON_APP_PASSWORD_16CHARS');
define('SMTP_FROM_NAME', 'EventHub Pro - ENSA Marrakech');
define('SMTP_ENCRYPTION', 'tls');
define('PROF_EMAIL', getenv('PROF_EMAIL') ?: 'walid.bouarifi@gmail.com');
