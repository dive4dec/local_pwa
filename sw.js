/**
 * local_pwa service worker.
 *
 * Deployed at the web root (<wwwroot>/sw.js) so its default scope is the whole
 * site (<wwwroot>/). This lets it intercept Moodle's static assets (which live
 * at /theme/... and /lib/...) without any nginx changes.
 *
 * Strategy: stale-while-revalidate for a small set of versioned, immutable
 * static asset prefixes. Everything else (HTML pages, POST, file downloads,
 * token/sesskey URLs) is left to the network untouched.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

var CACHE = 'local-pwa-v1';

// Derive the site-root path prefix from this SW's own location. The SW is
// always at <base>/sw.js, so stripping the filename yields <base> (e.g. /edb).
var BASE = self.location.pathname.replace(/sw\.js$/, '').replace(/\/$/, '') || '';

// Prefixes (after the site-root base) that are safe to cache. These are
// Moodle's versioned/cached static assets — content is fingerprinted by the
// timestamp segment in the path, so caching is safe. We deliberately do NOT
// cache: HTML, /draftfile/ (signed token URLs), anything with a query string
// that is not one of the known combo/cached assets, or non-GET requests.
var CACHEABLE_PREFIXES = [
  '/theme/styles.php/',
  '/lib/javascript.php/',
  '/theme/yui_combo.php',
  '/theme/image.php/',
  '/core/esm/',
  '/pix/'
];

// Hard cap on cached entries to keep the cache from growing unbounded.
var MAX_ENTRIES = 120;

function isCacheable(request) {
  if (request.method !== 'GET') {
    return false;
  }
  var url;
  try {
    url = new URL(request.url);
  } catch (e) {
    return false;
  }
  // Same origin only.
  if (url.origin !== self.location.origin) {
    return false;
  }
  // Never touch signed/token/session URLs.
  var qs = url.search;
  if (qs && (qs.indexOf('token=') !== -1 || qs.indexOf('sesskey=') !== -1 || qs.indexOf('key=') !== -1)) {
    return false;
  }
  // Never touch file-serving endpoints.
  var p = url.pathname;
  if (p.indexOf('/draftfile/') !== -1 || p.indexOf('/file.php') !== -1 || p.indexOf('/pluginfile.php') !== -1 ||
      p.indexOf('/tokenpluginfile.php') !== -1 || p.indexOf('/download/') !== -1) {
    return false;
  }
  // Strip the site-root base, then check the cacheable prefixes.
  var rel = (p.indexOf(BASE) === 0) ? p.slice(BASE.length) : p;
  for (var i = 0; i < CACHEABLE_PREFIXES.length; i++) {
    if (rel.indexOf(CACHEABLE_PREFIXES[i]) === 0) {
      // yui_combo.php uses a query string for the rollup — allow it (whitelisted).
      return true;
    }
  }
  return false;
}

function trimCache(cache) {
  return cache.keys().then(function (keys) {
    if (keys.length > MAX_ENTRIES) {
      return cache.delete(keys[0]).then(function () {
        return trimCache(cache);
      });
    }
  });
}

self.addEventListener('install', function (event) {
  // Skip waiting so an updated SW activates without a manual reload on the
  // next navigation.
  event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', function (event) {
  // Delete stale caches from previous versions, then take control of tabs.
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.map(function (k) {
        return (k.indexOf('local-pwa-') === 0 && k !== CACHE) ? caches.delete(k) : null;
      })).then(function () {
        return self.clients.claim();
      });
    })
  );
});

self.addEventListener('fetch', function (event) {
  var request = event.request;
  if (!isCacheable(request)) {
    return; // Fall through to the network.
  }
  // Stale-while-revalidate: serve cached copy if present, refresh in background.
  event.respondWith(
    caches.open(CACHE).then(function (cache) {
      return cache.match(request).then(function (cached) {
        var network = fetch(request).then(function (response) {
          if (response && response.ok) {
            cache.put(request, response.clone());
            trimCache(cache);
          }
          return response;
        }).catch(function () {
          // Network failed; if we had a stale copy use it, else rethrow.
          if (cached) {
            return cached;
          }
          throw new Error('offline');
        });
        return cached || network;
      });
    })
  );
});
