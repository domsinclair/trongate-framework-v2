<?php
//The main config file
//define('BASE_URL','');

//For local development when using Laravel Herd the following base url structure is used.
//If you want a hassle free way to fire up local web development sites then use Laravel Herd.
//https://herd.laravel.com/windows

define( 'BASE_URL','http://trongate-framework-v2.test/');
define('ENV', 'dev');
define('DEFAULT_MODULE', 'welcome');
define('DEFAULT_CONTROLLER', 'Welcome');
define('DEFAULT_METHOD', 'index');
define('MODULE_ASSETS_TRIGGER', '_module');