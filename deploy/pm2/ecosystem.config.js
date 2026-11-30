/**
 * PM2 config for the MBC dev backend (Laravel) on 127.0.0.1:5000.
 * nginx forwards http://<server>/mbc-dev-backend/ here (deploy/nginx/mbc-dev.conf).
 *
 *   pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-backend
 *   pm2 save                      # keep it running after a reboot
 *   pm2 logs mbc-dev-backend      # view logs
 *   pm2 restart mbc-dev-backend   # after deploying code / editing .env
 *
 * Uses PHP's built-in web server with several workers. That's fine for a dev
 * server; for production use php-fpm behind nginx instead.
 *
 * PHP 8.2+ is required (composer.lock). If `php` on the server is older, point
 * PHP_BIN at a newer binary, e.g.  PHP_BIN=/usr/bin/php8.3 pm2 start ...
 */
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..');
const PHP = process.env.PHP_BIN || 'php';

module.exports = {
  apps: [
    {
      name: 'mbc-dev-backend',
      cwd: ROOT,
      script: PHP,
      // Same front controller as `php artisan serve`; bound to localhost only (nginx is the public entry)
      args: '-S 127.0.0.1:5000 -t public server.php',
      interpreter: 'none',
      env: {
        // Handle several requests at once (the built-in server is single-threaded otherwise)
        PHP_CLI_SERVER_WORKERS: '4',
      },
      autorestart: true,
      min_uptime: '10s',
      max_restarts: 10,        // stop retrying if it crash-loops (e.g. port 5000 taken)
      restart_delay: 3000,
      kill_timeout: 5000,
      time: true,              // timestamps in pm2 logs
    },

    /*
     * Real-time broadcasting: relays events Laravel publishes to Redis
     * (BROADCAST_DRIVER=redis) to Socket.IO clients on port 6002.
     * Needs Redis running and `npm ci --prefix deploy/echo-server` once.
     *   pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-echo
     */
    {
      name: 'mbc-dev-echo',
      cwd: ROOT,
      script: path.join(ROOT, 'deploy', 'echo-server', 'node_modules', 'laravel-echo-server', 'bin', 'server.js'),
      args: 'start --config=laravel-echo-server.json',
      autorestart: true,
      min_uptime: '10s',
      max_restarts: 10,
      restart_delay: 3000,
      time: true,
    },

    /*
     * Optional: only needed if QUEUE_CONNECTION in .env is not "sync".
     *   pm2 start deploy/pm2/ecosystem.config.js --only mbc-dev-queue
     */
    {
      name: 'mbc-dev-queue',
      cwd: ROOT,
      script: PHP,
      args: 'artisan queue:work --sleep=3 --tries=3 --max-time=3600',
      interpreter: 'none',
      autorestart: true,
      max_restarts: 10,
      restart_delay: 5000,
      time: true,
    },
  ],
};
