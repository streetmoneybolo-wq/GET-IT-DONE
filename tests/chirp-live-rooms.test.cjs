const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const deferred = () => { let resolve; const promise = new Promise(r => { resolve = r; }); return { promise, resolve }; };
const response = data => ({ ok: true, json: async () => data });
const tick = () => new Promise(resolve => setImmediate(resolve));
function setup(fetch, Peer = class {}) {
  const window = { addEventListener() {} };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../js/chirp-live.js'), 'utf8'), {
    window, fetch, Promise, Date, Math, setTimeout, RTCPeerConnection: Peer,
    sessionStorage: { getItem: () => 'test' },
    document: { getElementById: () => ({ getAttribute: () => '#session=test' }) },
    navigator: { mediaDevices: {} }
  });
  return window.SMLChirpLive;
}

test('a delayed join from an old group cannot replace the current group', async () => {
  const old = deferred(), polls = [];
  const api = setup((url, init) => {
    if (url.endsWith('/join')) return JSON.parse(init.body).group === 1 ? old.promise : Promise.resolve(response({ self: 'new', members: [] }));
    if (url.includes('/poll?')) { polls.push(url); return new Promise(() => {}); }
    return Promise.resolve(response({}));
  });
  const first = api.listen(1);
  await api.listen(2);
  old.resolve(response({ self: 'old', members: [{ key: 'old', mode: 'speaker' }] }));
  await first; await tick();
  assert.equal(api.state().gid, 2);
  assert.equal(api.state().self, 'new');
  assert.equal(api.state().speakers, 0);
  assert.equal(polls.length, 1);
  assert.ok(polls[0].includes('group=2'));
});

test('switching groups starts a new poll and ignores the old poll response', async () => {
  const oldPoll = deferred(), polls = [];
  const api = setup((url, init) => {
    if (url.endsWith('/join')) return Promise.resolve(response({ self: String(JSON.parse(init.body).group), members: [] }));
    if (url.includes('/poll?')) { polls.push(url); return url.includes('group=1') ? oldPoll.promise : new Promise(() => {}); }
    return Promise.resolve(response({}));
  });
  await api.listen(1);
  await api.listen(2);
  assert.equal(polls.length, 2);
  oldPoll.resolve(response({ members: [{ key: 'old', mode: 'speaker' }], signals: [] }));
  await tick();
  assert.equal(api.state().gid, 2);
  assert.equal(api.state().speakers, 0);
  assert.equal(polls.length, 2);
});

test('a pending ICE lookup cannot create a peer after switching groups', async () => {
  const ice = deferred(); let created = 0;
  const api = setup((url, init) => {
    if (url.endsWith('/join')) return Promise.resolve(response(JSON.parse(init.body).group === 1 ? { self: 'me', members: [{ key: 'listener', mode: 'listener' }] } : { self: 'new', members: [] }));
    if (url === 'https://stockmarketloop-loop-kick.onrender.com/api/ice') return ice.promise;
    if (url.includes('/poll?')) return new Promise(() => {});
    return Promise.resolve(response({}));
  }, class { constructor() { created++; } });
  await api.arm(1);
  await api.listen(2);
  ice.resolve(response({ iceServers: [] }));
  await tick();
  assert.equal(created, 0);
});
