const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup() {
  let resolveMic;
  const mic = new Promise(resolve => { resolveMic = resolve; });
  let micCalls = 0;
  const requests = [];
  const window = { addEventListener() {} };
  const context = { window, Promise, Date, Math, setTimeout,
    sessionStorage: { getItem() { return 'test-client'; } },
    document: { getElementById() { return { getAttribute() { return '#session=test'; } }; } },
    navigator: { mediaDevices: { getUserMedia() { micCalls++; return mic; } } },
    fetch(url, init) {
      requests.push([url, init]);
      if (url.includes('/poll?')) return new Promise(() => {});
      return Promise.resolve({ ok: true, json: () => Promise.resolve(url.endsWith('/join') ? { self: 'me', members: [] } : {}) });
    }
  };
  vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../js/chirp-live.js'), 'utf8'), context);
  return { api: window.SMLChirpLive, resolveMic, requests, micCalls: () => micCalls };
}

test('releasing talk while microphone permission is pending stops the late stream', async () => {
  const { api, resolveMic, requests, micCalls } = setup();
  await api.arm(12);
  const pending = api.talkStart(12, 1);
  await Promise.resolve();
  assert.equal(micCalls(), 1);
  api.talkStop();
  let stopped = 0;
  const track = { stop() { stopped++; } };
  resolveMic({ getTracks: () => [track], getAudioTracks: () => [track] });
  assert.equal(await pending, null);
  assert.equal(stopped, 1);
  assert.equal(api.state().talking, false);
  assert.equal(requests.filter(([url, init]) => url.endsWith('/signal') && JSON.parse(init.body).payload.on === true).length, 0);
});

test('ordinary talk still opens and releases the microphone', async () => {
  const { api, resolveMic, requests } = setup();
  await api.arm(12);
  const pending = api.talkStart(12, 2);
  let stopped = 0;
  const track = { stop() { stopped++; } };
  resolveMic({ getTracks: () => [track], getAudioTracks: () => [track] });
  await pending;
  assert.equal(api.state().talking, true);
  assert.ok(requests.some(([url, init]) => url.endsWith('/signal') && JSON.parse(init.body).payload.on === true));
  api.talkStop();
  assert.equal(stopped, 1);
  assert.equal(api.state().talking, false);
});
