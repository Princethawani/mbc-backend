-- Runs once, when the MySQL volume is first created.
-- `mbc` (MYSQL_DATABASE) is the app database; `mbc_testing` is the throwaway database for `php artisan test`.
CREATE DATABASE IF NOT EXISTS `mbc_testing`;
