<?php
//Database settings

//This should be set to the database type you are using, either sqlite for SQLite or mysql for MySQL
//The default is sqlite.
define('DB_TYPE', 'sqlite');

//This is the name of the database file. If you are using SQLite, this is the name database file
// (ending in either .sqlite or .db) .
// If you are using MySQL, this is the name of the database.

// By default this is set to create a sqlite database file called database.db.
//This will be in a folder called storage in the project root.
define('DATABASE', __DIR__ . '/../storage/database.db');


define('HOST', '127.0.0.1');
define('PORT', '3306');
define('USER', 'root');
define('PASSWORD', '');
