const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup() {
  let resolveMic;
  const mic = new Promise(resolve => { resolveMic = resolve; });
  let micCalls = 0;
  const requests = [];
  const window = { addEventListener() {}, SML_GK: { nonce: 'nonce-test' } };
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

test('starting and ending talk informs the native open line for the correct group', async () => {
  const { api, resolveMic, requests } = setup();
  await api.arm(12);
  const pending = api.talkStart(12, 7);
  const track = { stop() {} };
  resolveMic({ getTracks: () => [track], getAudioTracks: () => [track] });
  await pending;
  api.talkStop();
  await Promise.resolve();
  const line = requests.filter(([url]) => url === '/wp-json/sml-app/v1/line').map(([, init]) => ({ body: JSON.parse(init.body), nonce: init.headers['X-WP-Nonce'] }));
  assert.deepEqual(line.map(x => x.body), [
    { group_id: 12, channel_id: 7, action: 'talk' },
    { group_id: 12, channel_id: 0, action: 'end' },
  ]);
  assert.ok(line.every(x => x.nonce === 'nonce-test'));
});

test('leaving a speaking room ends its native open line', async () => {
  const { api, resolveMic, requests } = setup();
  await api.arm(12);
  const pending = api.talkStart(12, 7);
  const track = { stop() {} };
  resolveMic({ getTracks: () => [track], getAudioTracks: () => [track] });
  await pending;
  api.stop();
  await Promise.resolve();
  const line = requests.filter(([url]) => url === '/wp-json/sml-app/v1/line').map(([, init]) => JSON.parse(init.body));
  assert.deepEqual(line.at(-1), { group_id: 12, channel_id: 0, action: 'end' });
});

test('a listener leaving cannot end the speaker native line', async () => {
  const { api, requests } = setup();
  await api.listen(12);
  api.stop();
  await Promise.resolve();
  assert.equal(requests.filter(([url]) => url === '/wp-json/sml-app/v1/line').length, 0);
});
