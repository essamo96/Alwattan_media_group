/* Service worker: a digital-media file keeps uploading while the admin opens another page. */
var jobs = {};

function broadcast(msg) {
    return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clients) {
        clients.forEach(function (client) {
            client.postMessage(msg);
        });
    });
}

function publicJob(job) {
    return {
        id: job.id,
        label: job.label,
        progress: job.progress || 0,
        status: job.status,
        error: job.error || ''
    };
}

function snapshot() {
    return Object.keys(jobs).map(function (id) { return publicJob(jobs[id]); });
}

function db() {
    return new Promise(function (resolve, reject) {
        var request = indexedDB.open('media-upload', 1);
        request.onupgradeneeded = function () {
            if (!request.result.objectStoreNames.contains('jobs')) {
                request.result.createObjectStore('jobs', { keyPath: 'id' });
            }
        };
        request.onsuccess = function () { resolve(request.result); };
        request.onerror = function () { reject(request.error); };
    });
}

function persist(job, force) {
    var now = Date.now();
    if (!force && job.lastPersist && (now - job.lastPersist) < 5000) {
        if (!job.persistTimer) {
            job.persistTimer = setTimeout(function () {
                job.persistTimer = null;
                persist(job, false);
            }, 5000);
        }
        return Promise.resolve();
    }
    job.lastPersist = now;
    var record = {
        id: job.id,
        label: job.label,
        token: job.token,
        uploadUrl: job.uploadUrl,
        attachUrl: job.attachUrl,
        safe: job.safe,
        identifier: job.identifier,
        itemId: job.itemId || '',
        path: job.path || '',
        done: job.done || 0,
        total: job.total,
        sent: job.sent || {},
        status: job.status,
        progress: job.progress || 0,
        error: job.error || '',
        chunkSize: job.chunkSize,
        parallel: job.parallel
    };
    return db().then(function (database) {
        return new Promise(function (resolve) {
            var tx = database.transaction('jobs', 'readwrite');
            var store = tx.objectStore('jobs');
            var get = store.get(job.id);
            get.onsuccess = function () {
                var prev = get.result;
                record.file = (prev && prev.file) || job.file;
                store.put(record);
            };
            get.onerror = function () { resolve(); };
            tx.oncomplete = function () { resolve(); };
            tx.onerror = function () { resolve(); };
        });
    }).catch(function () {});
}

function forget(id) {
    return db().then(function (database) {
        return new Promise(function (resolve) {
            var tx = database.transaction('jobs', 'readwrite');
            tx.objectStore('jobs').delete(id);
            tx.oncomplete = function () { resolve(); };
            tx.onerror = function () { resolve(); };
        });
    }).catch(function () {});
}

function storedJobs() {
    return db().then(function (database) {
        return new Promise(function (resolve) {
            var tx = database.transaction('jobs', 'readonly');
            var request = tx.objectStore('jobs').getAll();
            request.onsuccess = function () { resolve(request.result || []); };
            request.onerror = function () { resolve([]); };
        });
    }).catch(function () { return []; });
}

function settle(job) {
    if (job && typeof job.finish === 'function' && !job.settled) {
        job.settled = true;
        job.finish();
    }
}

function arm(job) {
    job.finished = new Promise(function (resolve) { job.finish = resolve; });
    job.inflight = 0;
    job.flying = {};
    job.retries = job.retries || {};
    job.tokenWait = [];
    job.attaching = false;
    job.sent = job.sent || {};
    if (!job.chunkSize) job.chunkSize = 2 * 1024 * 1024;
    if (!job.parallel) job.parallel = 2;
    job.next = 1;
}

function safeName(file) {
    var ext = 'bin';
    var match = String(file && file.name || '').match(/\.([A-Za-z0-9]{1,8})$/);
    if (match) ext = match[1].toLowerCase();
    return 'upload.' + ext;
}

function start(job) {
    jobs[job.id] = job;
    if (job.path && job.itemId) {
        attach(job);
        return;
    }
    if (job.path) {
        job.status = 'waiting';
        broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
        return;
    }
    job.status = 'uploading';
    broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
    pump(job);
}

function enqueue(msg) {
    if (!msg || !msg.file || !msg.id || !msg.uploadUrl || jobs[msg.id]) return null;
    var chunkSize = parseInt(msg.chunkSize, 10);
    if (!chunkSize || chunkSize < 256 * 1024) chunkSize = 8 * 1024 * 1024;
    var parallel = parseInt(msg.parallel, 10);
    if (!parallel || parallel < 1) parallel = 3;
    if (parallel > 4) parallel = 4;
    var job = {
        id: msg.id,
        file: msg.file,
        label: msg.label || msg.file.name || 'ملف وسائط',
        token: msg.token || '',
        uploadUrl: msg.uploadUrl,
        attachUrl: msg.attachUrl,
        safe: safeName(msg.file),
        identifier: ('m' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10)).replace(/[^A-Za-z0-9]/g, ''),
        progress: 0,
        status: 'uploading',
        itemId: '',
        path: '',
        done: 0,
        total: Math.max(1, Math.ceil((msg.file.size || 1) / chunkSize)),
        sent: {},
        chunkSize: chunkSize,
        parallel: parallel
    };
    arm(job);
    start(job);
    persist(job, true);
    return job;
}

function bind(msg) {
    var job = jobs[msg.id];
    if (!job || job.status === 'cancelled') return;
    job.itemId = msg.itemId || '';
    if (msg.label) job.label = msg.label;
    persist(job, true);
    if (job.path && job.itemId) attach(job);
    broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
}

function cancel(id) {
    var job = jobs[id];
    if (!job) return;
    job.status = 'cancelled';
    delete jobs[id];
    settle(job);
    forget(id);
    broadcast({ type: 'removed', id: id });
}

function setToken(token) {
    Object.keys(jobs).forEach(function (id) {
        var job = jobs[id];
        job.token = token;
        var waiting = job.tokenWait.splice(0, job.tokenWait.length);
        waiting.forEach(function (num) { sendChunk(job, num); });
        pump(job);
        persist(job, true);
    });
}

function pump(job) {
    if (!job || job.status === 'cancelled' || job.status === 'error' || job.status === 'done' || job.status === 'attaching' || job.path) return;
    while (job.inflight < (job.parallel || 2) && job.next <= job.total && job.tokenWait.length === 0) {
        sendChunk(job, job.next++);
    }
    if (job.next > job.total && job.inflight === 0 && !job.path) {
        var missing = false;
        for (var n = 1; n <= job.total; n++) {
            if (!job.sent[n]) missing = true;
        }
        if (!missing) {
            if (!job.confirming) {
                job.confirming = true;
                job.sent[job.total] = false;
                sendChunk(job, job.total);
            }
            return;
        }
    }
}

function sendChunk(job, num) {
    if (!jobs[job.id] || job.status === 'cancelled' || job.status === 'error' || job.sent[num] || job.flying[num]) return;
    job.flying[num] = true;
    job.inflight++;
    var startByte = (num - 1) * job.chunkSize;
    var blob = job.file.slice(startByte, Math.min(job.file.size, startByte + job.chunkSize));
    var body = new FormData();
    body.append('_token', job.token);
    body.append('resumableChunkNumber', String(num));
    body.append('resumableChunkSize', String(job.chunkSize));
    body.append('resumableCurrentChunkSize', String(blob.size));
    body.append('resumableTotalSize', String(job.file.size));
    body.append('resumableTotalChunks', String(job.total));
    body.append('resumableIdentifier', job.identifier);
    body.append('resumableFilename', job.safe);
    body.append('resumableRelativePath', job.safe);
    body.append('file', blob, job.safe);

    fetch(job.uploadUrl, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': job.token,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    }).then(function (res) {
        if (res.status === 419) {
            release(job, num);
            job.tokenWait.push(num);
            broadcast({ type: 'need-token' });
            return null;
        }
        return res.text().then(function (text) {
            var payload = {};
            if (text) {
                try { payload = JSON.parse(text); } catch (e) { payload = {}; }
            }
            if (!res.ok || (payload && payload.done === false && payload.message)) {
                var error = new Error((payload && payload.message) || ('HTTP ' + res.status));
                error.status = res.status;
                throw error;
            }
            return payload || {};
        });
    }).then(function (payload) {
        if (!payload || !jobs[job.id] || job.status === 'cancelled') return;
        release(job, num);
        if (job.path || job.sent[num]) return;
        job.sent[num] = true;
        job.done++;
        job.progress = Math.min(1, job.done / job.total);
        if (payload.path) {
            job.path = payload.path;
            job.progress = 1;
            job.status = job.itemId ? 'attaching' : 'waiting';
            persist(job, true);
            broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
            if (job.itemId) attach(job);
            return;
        }
        job.status = 'uploading';
        pump(job);
        persist(job, false);
        broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
    }).catch(function (err) {
        if (!jobs[job.id] || job.status === 'cancelled') return;
        release(job, num);
        var status = err && err.status;
        if ([400, 403, 404, 413, 415, 422].indexOf(status) !== -1) {
            job.status = 'error';
            job.error = (err && err.message) || 'تعذّر رفع الملف';
            persist(job, true);
            settle(job);
            broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
            return;
        }
        job.retries[num] = (job.retries[num] || 0) + 1;
        if (job.retries[num] > 40) {
            job.status = 'error';
            job.error = (err && err.message) || 'تعذّر رفع الملف';
            persist(job, true);
            settle(job);
            broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
            return;
        }
        setTimeout(function () {
            if (!jobs[job.id] || job.status === 'cancelled' || job.status === 'error') return;
            sendChunk(job, num);
        }, 4000);
    });
}

function release(job, num) {
    job.flying[num] = false;
    job.inflight = Math.max(0, job.inflight - 1);
}

function attach(job) {
    if (!jobs[job.id] || !job.path || !job.itemId || job.status === 'cancelled' || job.attaching) return;
    job.attaching = true;
    job.status = 'attaching';
    broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
    var body = new FormData();
    body.append('_token', job.token);
    body.append('id', job.itemId);
    body.append('path', job.path);
    fetch(job.attachUrl, {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': job.token,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    }).then(function (res) {
        return res.json().then(function (payload) {
            if (!res.ok || !payload || !payload.ok) {
                throw new Error((payload && payload.message) || 'attach');
            }
            return payload;
        });
    }).then(function () {
        job.status = 'done';
        job.progress = 1;
        job.attaching = false;
        forget(job.id);
        broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
        setTimeout(function () {
            delete jobs[job.id];
            settle(job);
            broadcast({ type: 'removed', id: job.id });
        }, 8000);
    }).catch(function () {
        job.attaching = false;
        job.attachTries = (job.attachTries || 0) + 1;
        if (job.attachTries > 5) {
            job.status = 'error';
            job.error = 'حُفظ المحتوى وتعذّر ربط الملف';
        persist(job, true);
            settle(job);
            broadcast(Object.assign({ type: 'progress' }, publicJob(job)));
            return;
        }
        setTimeout(function () { attach(job); }, 3000);
    });
}

function restoreJobs() {
    return storedJobs().then(function (rows) {
        rows.forEach(function (row) {
            if (!row || !row.id || jobs[row.id] || !row.file) return;
            if (row.status === 'done' || row.status === 'cancelled' || row.status === 'error') return;
            arm(row);
            start(row);
        });
    });
}

function holdOpen() {
    var pending = Object.keys(jobs).map(function (id) {
        return jobs[id].finished || Promise.resolve();
    });
    return pending.length ? Promise.all(pending) : Promise.resolve();
}

self.addEventListener('install', function (event) {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim().then(restoreJobs).then(holdOpen));
});

self.addEventListener('message', function (event) {
    var msg = event.data || {};
    if (msg.type === 'enqueue') {
        var job = enqueue(msg);
        if (job) event.waitUntil(job.finished);
        return;
    }
    if (msg.type === 'hello') {
        event.waitUntil(restoreJobs().then(function () {
            if (event.source) event.source.postMessage({ type: 'snapshot', jobs: snapshot() });
            return holdOpen();
        }));
        return;
    }
    if (msg.type === 'bind') bind(msg);
    else if (msg.type === 'cancel') cancel(msg.id);
    else if (msg.type === 'token' && msg.token) setToken(msg.token);
});
