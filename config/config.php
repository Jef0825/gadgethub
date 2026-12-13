<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gadgethub');

define('SITE_URL', 'http://localhost/gadgethub');
define('SITE_NAME', 'GadgetHub');

define('DEV_MODE', true);

define('ADMIN_ROLE', 'admin');
define('USER_ROLE', 'user');

if (!defined('_SECURE')) {
    define('_SECURE', true);
}
