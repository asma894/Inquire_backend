import './bootstrap';

import Alpine from 'alpinejs';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
 
// Real-time (Pusher) is optional. Only initialise Echo when a key was baked in
// at build time — otherwise Pusher's constructor throws ("You must pass your
// app key"), which would abort this module before Alpine.start() and leave the
// whole admin UI without any Alpine bindings (broken layout). Guarding it keeps
// the panel fully functional even when broadcasting isn't configured.
const pusherKey = import.meta.env.VITE_PUSHER_APP_KEY;

if (pusherKey) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster:   'pusher',
        key:           pusherKey,
        cluster:       import.meta.env.VITE_PUSHER_APP_CLUSTER,
        forceTLS:      true,
        authEndpoint:  '/broadcasting/auth',
        authTransport: 'ajax',
        auth: {
            headers: {
                'X-CSRF-TOKEN':     document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept':           'application/json',
            },
        },
    });
} else {
    console.warn('[AdminView] VITE_PUSHER_APP_KEY not set — real-time features disabled.');
}

window.Alpine = Alpine;

Alpine.start();
