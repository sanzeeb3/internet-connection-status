# Internet Connection Status

WordPress plugin that tells visitors the moment their internet connection drops, slows down or comes back, and holds forms so nothing is sent into the void while offline.

- WordPress.org: https://wordpress.org/plugins/internet-connection-status/
- Version 2.0 is a complete rewrite. Nothing from 1.x was kept.

## Development

No build step. The plugin is plain PHP, CSS and JavaScript.

```
assets/js/icstatus.js   Connection monitor (front end + dashboard)
assets/css/icstatus.css Notice styles
src/                    Settings, asset loading, settings screen
.wordpress-org/         Directory icon and banners (uploaded to SVN /assets)
```

### Hooks

- `icstatus_load_frontend` (filter, bool): load on the current front-end request.
- `icstatus_script_config` (filter, array): configuration passed to the script.
- JS events on `document`: `icstatus:offline`, `icstatus:online`, `icstatus:slow`.
- JS API: `window.icstatus.check()`, `.isOffline()`, `.preview( kind )`, `.hide()`.
