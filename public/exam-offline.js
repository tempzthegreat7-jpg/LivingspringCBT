/**
 * exam-offline.js — LivingspringCBT Offline Persistence
 *
 * Manages IndexedDB storage for exam state so exams can be taken
 * fully offline (questions rendered from injected JSON, answers
 * persisted locally, submitted when connectivity returns).
 *
 * DB version 2 schema:
 *   examSessions   — one record per exam attempt, keyed by sessionKey (string)
 *   examAnswers    — one record per (sessionKey, questionIndex) — compound unique key
 *   pendingSubmissions — queued final submissions for background sync
 *   pendingAutosaves   — queued autosaves for background sync
 */

(function () {
  'use strict';

  const DB_NAME    = 'cbt-exam-offline';
  const DB_VERSION = 2;

  class ExamOfflineManager {
    constructor() {
      this.db = null;
      // initPromise resolves when IDB is open (or failed gracefully)
      this.initPromise = this._open();
    }

    // ── Open / upgrade ────────────────────────────────────────────────────────
    _open() {
      return new Promise((resolve) => {
        if (!window.indexedDB) {
          resolve(); // IDB not supported — degrade gracefully
          return;
        }

        const req = indexedDB.open(DB_NAME, DB_VERSION);

        req.onupgradeneeded = (event) => {
          const db = event.target.result;
          const oldVersion = event.oldVersion || 0;

          // examSessions — keyed by sessionKey string
          if (!db.objectStoreNames.contains('examSessions')) {
            const ss = db.createObjectStore('examSessions', { keyPath: 'sessionKey' });
            ss.createIndex('byStatus', 'status', { unique: false });
          }

          // examAnswers — compound key [sessionKey, questionIndex] for true upsert
          if (!db.objectStoreNames.contains('examAnswers')) {
            db.createObjectStore('examAnswers', { keyPath: ['sessionKey', 'questionIndex'] });
          }

          // pendingSubmissions — auto-increment, for background sync of final submit
          if (!db.objectStoreNames.contains('pendingSubmissions')) {
            db.createObjectStore('pendingSubmissions', { keyPath: 'id', autoIncrement: true });
          }

          // pendingAutosaves — auto-increment, for background sync of autosave pings
          if (!db.objectStoreNames.contains('pendingAutosaves')) {
            db.createObjectStore('pendingAutosaves', { keyPath: 'id', autoIncrement: true });
          }

          // Migration: drop old incompatible stores from v1
          if (oldVersion < 2) {
            ['examFlags', 'examTimer'].forEach((name) => {
              if (db.objectStoreNames.contains(name)) {
                db.deleteObjectStore(name);
              }
            });
          }
        };

        req.onsuccess = (event) => {
          this.db = event.target.result;
          resolve();
        };

        req.onerror = (event) => {
          console.warn('[ExamOffline] IndexedDB open failed:', event.target.error);
          resolve(); // non-fatal
        };

        req.onblocked = () => {
          console.warn('[ExamOffline] IndexedDB blocked by older tab');
          resolve();
        };
      });
    }

    // ── Save full session state ───────────────────────────────────────────────
    saveSessionState(state) {
      if (!this.db) return Promise.resolve();
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction(['examSessions'], 'readwrite');
        const req = tx.objectStore('examSessions').put({
          ...state,
          savedAt: new Date().toISOString(),
        });
        req.onsuccess = () => resolve();
        req.onerror   = () => reject(req.error);
      });
    }

    // ── Get session state ─────────────────────────────────────────────────────
    getSessionState(sessionKey) {
      if (!this.db) return Promise.resolve(null);
      return new Promise((resolve) => {
        const tx  = this.db.transaction(['examSessions'], 'readonly');
        const req = tx.objectStore('examSessions').get(sessionKey);
        req.onsuccess = () => resolve(req.result || null);
        req.onerror   = () => resolve(null);
      });
    }

    // ── Save a single answer (true upsert via compound key) ───────────────────
    saveAnswer(sessionKey, questionIndex, answer, flagged = false) {
      if (!this.db) return Promise.resolve();
      return new Promise((resolve, reject) => {
        const tx  = this.db.transaction(['examAnswers'], 'readwrite');
        const req = tx.objectStore('examAnswers').put({
          sessionKey,
          questionIndex: Number(questionIndex),
          answer:        String(answer),
          flagged:       !!flagged,
          savedAt:       new Date().toISOString(),
        });
        req.onsuccess = () => resolve();
        req.onerror   = () => reject(req.error);
      });
    }

    // ── Save all answers at once ──────────────────────────────────────────────
    saveAllAnswers(sessionKey, answers, flags) {
      if (!this.db) return Promise.resolve();
      return new Promise((resolve, reject) => {
        const tx    = this.db.transaction(['examAnswers'], 'readwrite');
        const store = tx.objectStore('examAnswers');
        answers.forEach((answer, index) => {
          store.put({
            sessionKey,
            questionIndex: index,
            answer:        String(answer || ''),
            flagged:       !!(flags && flags[index]),
            savedAt:       new Date().toISOString(),
          });
        });
        tx.oncomplete = () => resolve();
        tx.onerror    = () => reject(tx.error);
      });
    }

    // ── Get all answers for a session ─────────────────────────────────────────
    getAllAnswers(sessionKey) {
      if (!this.db) return Promise.resolve([]);
      return new Promise((resolve) => {
        const tx    = this.db.transaction(['examAnswers'], 'readonly');
        const store = tx.objectStore('examAnswers');
        const range = IDBKeyRange.bound([sessionKey, 0], [sessionKey, Infinity]);
        const req   = store.getAll(range);
        req.onsuccess = () => {
          const rows = (req.result || []).sort((a, b) => a.questionIndex - b.questionIndex);
          resolve(rows);
        };
        req.onerror = () => resolve([]);
      });
    }

    // ── Queue a pending autosave (for background sync when offline) ───────────
    queueAutosave(payload) {
      if (!this.db) return Promise.resolve();
      return new Promise((resolve) => {
        const tx  = this.db.transaction(['pendingAutosaves'], 'readwrite');
        const req = tx.objectStore('pendingAutosaves').put({
          payload,
          queuedAt: new Date().toISOString(),
        });
        req.onsuccess = () => resolve();
        req.onerror   = () => resolve();
      });
    }

    // ── Queue a pending final submission ──────────────────────────────────────
    queueSubmission(payload) {
      if (!this.db) return Promise.resolve();
      return new Promise((resolve) => {
        const tx  = this.db.transaction(['pendingSubmissions'], 'readwrite');
        const req = tx.objectStore('pendingSubmissions').put({
          payload,
          queuedAt: new Date().toISOString(),
        });
        req.onsuccess = () => resolve();
        req.onerror   = () => resolve();
      });
    }

    // ── Clear all data for a session (after successful submit) ────────────────
    clearSession(sessionKey) {
      if (!this.db) return Promise.resolve();
      const stores = ['examSessions', 'examAnswers'];
      return Promise.all(stores.map((storeName) =>
        new Promise((resolve) => {
          const tx = this.db.transaction([storeName], 'readwrite');
          if (storeName === 'examSessions') {
            tx.objectStore(storeName).delete(sessionKey);
          } else {
            // Delete all answers for this session
            const store = tx.objectStore(storeName);
            const range = IDBKeyRange.bound([sessionKey, 0], [sessionKey, Infinity]);
            const req = store.openCursor(range);
            req.onsuccess = (e) => {
              const cursor = e.target.result;
              if (cursor) { cursor.delete(); cursor.continue(); }
            };
          }
          tx.oncomplete = resolve;
          tx.onerror = resolve;
        })
      ));
    }

    // ── Register background sync (graceful if not supported) ─────────────────
    requestBackgroundSync(tag) {
      if ('serviceWorker' in navigator && 'SyncManager' in window) {
        navigator.serviceWorker.ready
          .then((reg) => reg.sync.register(tag))
          .catch(() => {});
      }
    }
  }

  // Expose singleton
  window.examOffline = new ExamOfflineManager();
})();
