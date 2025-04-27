window._ = require('lodash');

import Echo from 'laravel-echo';
import socketio from 'socket.io-client';

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

window.io = socketio;

window.Echo = new Echo({
    broadcaster: 'socket.io',
    host: 'https://localhost:6002', // Replace with your Socket.io server URL
});


window.axios = require('axios');

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';


