/**
 * Service Worker — LivingspringCBT Offline Exam
 *
 * Strategy:
 *  - Static assets (CSS, JS, fonts, favicon) → Cache-first, stale-while-revalidate
 *  - Question images (/uploads/*, /images/*) → Cache-first (pre-cached at exam start)
 *  - Navigation (GET /student/question, /process via GET) → Network-first, cache fallback
 *  - API / mutations (POST, /student/session/ping, /process POST) → Network-only
 *    If offline: return synthetic JSON so the page keeps working
 *  - Background Sync tag "exam-submit" → flush pending submission from IndexedDB
 */

const CACHE_VERSION = 'v3';
const STATIC_CACHE  = `cbt-static-${CACHE_VERSION}`;
const EXAM_CACHE    = `cbt-exam-${CACHE_VERSION}`;    // question pages + images
const IMAGE_CACHE   = `cbt-images-${CACHE_VERSION}`;  // question images

// Core static assets to pre-cache on install
const STATIC_ASSETS = [
  '/css/question-style.css',
  '/css/transitions.css',
  '/exam-offline.js',
  '/favicon.svg',
];

// ─── Install ──────────────────────────────────────────────────────────────────
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      cache.addAll(STATIC_ASSETS).catch(() => {
        // Non-fatal: some assets may not exist yet
      })
    )
  );
  self.skipWaiting();
});

// ─── Activate ─────────────────────────────────────────────────────────────────
self.addEventListener('activate', (event) => {
  const keepCaches = new Set([STATIC_CACHE, EXAM_CACHE, IMAGE_CACHE]);
  event.waitUntil(
    caches.keys().then((names) =>
      Promise.all(
        names
          .filter((n) => !keepCaches.has(n))
          .map((n) => caches.delete(n))
      )
    )
  );
  self.clients.claim();
});

// ─── Message handler (from page: cache images on exam start) ──────────────────
self.addEventListener('message', (event) => {
  const { type, images } = event.data || {};

  if (type === 'CACHE_EXAM_IMAGES' && Array.isArray(images)) {
    caches.open(IMAGE_CACHE).then((cache) => {
      const fetches = images.map((url) =>
        cache.match(url).then((hit) => {
          if (!hit) {
            return fetch(url, { mode: 'no-cors' })
              .then((res) => cache.put(url, res))
              .catch(() => {});
          }
        })
      );
      Promise.all(fetches).then(() => {
        if (event.source && event.source.postMessage) {
          event.source.postMessage({ type: 'EXAM_IMAGES_CACHED', count: images.length });
        }
      });
    });
    return;
  }

  if (type === 'CACHE_EXAM_PAGE') {
    // Cache the current question page HTML so it works offline
    const { url } = event.data;
    if (url) {
      caches.open(EXAM_CACHE).then((cache) =>
        fetch(url).then((res) => {
          if (res.ok) cache.put(url, res.clone());
        }).catch(() => {})
      );
    }
  }
});

// ─── Fetch ────────────────────────────────────────────────────────────────────
self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Skip: non-http, chrome-extension, admin/teacher routes
  if (!request.url.startsWith('http')) return;
  if (url.pathname.startsWith('/admin') || url.pathname.startsWith('/teacher')) return;

  // ── POST requests: network-only, offline fallback JSON ──────────────────────
  if (request.method === 'POST') {
    event.respondWith(
      fetch(request).catch(() => {
        // /student/session/ping offline fallback — tell the page it's saved locally
        if (url.pathname === '/student/session/ping') {
          return new Response(
            JSON.stringify({ ok: true, offline: true, message: 'Saved locally' }),
            { status: 200, headers: { 'Content-Type': 'application/json' } }
          );
        }
        // /process (final submit) offline fallback — do NOT fake success
        return new Response(
          JSON.stringify({ ok: false, offline: true, message: 'No connection. Your answers are saved locally and will sync when you reconnect.' }),
          { status: 503, headers: { 'Content-Type': 'application/json' } }
        );
      })
    );
    return;
  }

  // ── GET: Question images → Cache-first ──────────────────────────────────────
  if (url.pathname.startsWith('/uploads/') || url.pathname.startsWith('/images/')) {
    event.respondWith(
      caches.open(IMAGE_CACHE).then((cache) =>
        cache.match(request).then((hit) => {
          if (hit) return hit;
          return fetch(request).then((res) => {
            if (res.ok) cache.put(request, res.clone());
            return res;
          }).catch(() =>
            new Response('', { status: 408, statusText: 'Image unavailable offline' })
          );
        })
      )
    );
    return;
  }

  // ── GET: Static assets (CSS/JS/fonts/favicon) → Cache-first ────────────────
  if (
    url.pathname.startsWith('/css/') ||
    url.pathname.startsWith('/js/') ||
    url.pathname.endsWith('.js') ||
    url.pathname.endsWith('.svg') ||
    url.pathname.includes('fonts.googleapis.com') ||
    url.pathname.includes('fonts.gstatic.com')
  ) {
    event.respondWith(
      caches.open(STATIC_CACHE).then((cache) =>
        cache.match(request).then((hit) => {
          const networkFetch = fetch(request).then((res) => {
            if (res.ok) cache.put(request, res.clone());
            return res;
          }).catch(() => hit || new Response('', { status: 408 }));
          return hit || networkFetch;
        })
      )
    );
    return;
  }

  // ── GET: Question page navigation → Network-first, exam cache fallback ───────
  if (
    url.pathname === '/student/question' ||
    url.pathname.startsWith('/student/question')
  ) {
    event.respondWith(
      fetch(request).then((res) => {
        if (res.ok) {
          caches.open(EXAM_CACHE).then((cache) => cache.put(request, res.clone()));
        }
        return res;
      }).catch(() =>
        caches.match(request).then((hit) =>
          hit ||
          caches.match('/student/question') ||
          new Response('<h1>Offline</h1><p>Your answers are saved locally.</p>', {
            status: 200,
            headers: { 'Content-Type': 'text/html' },
          })
        )
      )
    );
    return;
  }

  // ── Default: network with static cache fallback ──────────────────────────────
  event.respondWith(
    fetch(request).catch(() =>
      caches.match(request).then((hit) => hit || new Response('', { status: 408 }))
    )
  );
});

// ─── Background Sync ──────────────────────────────────────────────────────────
self.addEventListener('sync', (event) => {
  if (event.tag === 'exam-submit') {
    event.waitUntil(handleBackgroundSubmit());
  }
  if (event.tag === 'exam-autosave') {
    event.waitUntil(handleBackgroundAutosave());
  }
});

async function handleBackgroundSubmit() {
  let db;
  try {
    db = await openIDB();
  } catch {
    return; // IDB not available
  }

  const pending = await getAllPendingSubmissions(db);
  for (const record of pending) {
    try {
      const res = await fetch('/process', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: buildFormBody(record.payload),
      });
      if (res.ok || res.status < 500) {
        await deletePendingSubmission(db, record.id);
        // Notify all open clients
        const clients = await self.clients.matchAll();
        clients.forEach((c) =>
          c.postMessage({ type: 'SUBMIT_SYNCED', sessionId: record.payload.sessionId })
        );
      }
    } catch {
      // Will retry on next sync
    }
  }
}

async function handleBackgroundAutosave() {
  let db;
  try { db = await openIDB(); } catch { return; }
  const pending = await getAllPendingAutosaves(db);
  for (const record of pending) {
    try {
      const res = await fetch('/student/session/ping', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(record.payload),
      });
      if (res.ok) {
        await deletePendingAutosave(db, record.id);
      }
    } catch {
      break; // Still offline, stop trying
    }
  }
}

// ─── IDB helpers (SW scope) ───────────────────────────────────────────────────
function openIDB() {
  return new Promise((resolve, reject) => {
    const req = indexedDB.open('cbt-exam-offline', 2);
    req.onsuccess = () => resolve(req.result);
    req.onerror = () => reject(req.error);
    req.onupgradeneeded = (e) => {
      const d = e.target.result;
      if (!d.objectStoreNames.contains('pendingSubmissions')) {
        d.createObjectStore('pendingSubmissions', { keyPath: 'id', autoIncrement: true });
      }
      if (!d.objectStoreNames.contains('pendingAutosaves')) {
        d.createObjectStore('pendingAutosaves', { keyPath: 'id', autoIncrement: true });
      }
    };
  });
}

function getAllPendingSubmissions(db) {
  return new Promise((resolve) => {
    const tx = db.transaction('pendingSubmissions', 'readonly');
    const req = tx.objectStore('pendingSubmissions').getAll();
    req.onsuccess = () => resolve(req.result || []);
    req.onerror = () => resolve([]);
  });
}

function deletePendingSubmission(db, id) {
  return new Promise((resolve) => {
    const tx = db.transaction('pendingSubmissions', 'readwrite');
    tx.objectStore('pendingSubmissions').delete(id);
    tx.oncomplete = resolve;
    tx.onerror = resolve;
  });
}

function getAllPendingAutosaves(db) {
  return new Promise((resolve) => {
    const tx = db.transaction('pendingAutosaves', 'readonly');
    const req = tx.objectStore('pendingAutosaves').getAll();
    req.onsuccess = () => resolve(req.result || []);
    req.onerror = () => resolve([]);
  });
}

function deletePendingAutosave(db, id) {
  return new Promise((resolve) => {
    const tx = db.transaction('pendingAutosaves', 'readwrite');
    tx.objectStore('pendingAutosaves').delete(id);
    tx.oncomplete = resolve;
    tx.onerror = resolve;
  });
}

function buildFormBody(obj) {
  return Object.entries(obj)
    .filter(([, v]) => v !== undefined && v !== null)
    .map(([k, v]) =>
      `${encodeURIComponent(k)}=${encodeURIComponent(
        typeof v === 'object' ? JSON.stringify(v) : String(v)
      )}`
    )
    .join('&');
}
