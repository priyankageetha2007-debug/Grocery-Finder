'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../assets/js/script.js'), 'utf8');
let passed = 0;

function test(name, run) {
  run();
  passed++;
  console.log(`[PASS] ${name}`);
}

function loadPage({ value = '2', min = '1', max = '5', autoSubmit = true, flash = null, bootstrap } = {}) {
  const listeners = {};
  const alerts = [];
  const timers = [];
  let submitted = 0;
  const form = {
    requestSubmit() { submitted++; },
    submit() { throw new Error('Quantity updates must not bypass form validation.'); }
  };
  let inputValue = value;
  const input = {
    min,
    get value() { return inputValue; },
    set value(newValue) { inputValue = String(newValue); },
    getAttribute(name) { return { min, max }[name] ?? null; },
    closest() { return autoSubmit ? form : null; },
    addEventListener(name, listener) { listeners[name] = listener; }
  };
  function button(name) {
    return {
      parentElement: { querySelector() { return input; } },
      closest() { return autoSubmit ? form : null; },
      addEventListener(event, listener) { listeners[name] = listener; }
    };
  }
  const elements = {
    '.clay-alert': flash ? [flash] : [],
    'form.confirm-action': [],
    '.qty-btn-minus': [button('minus')],
    '.qty-btn-plus': [button('plus')],
    '.qty-input': [input]
  };
  const context = {
    document: {
      addEventListener(name, callback) { callback(); },
      querySelectorAll(selector) { return elements[selector] || []; },
      querySelector() { return null; }
    },
    setTimeout(callback) { timers.push(callback); },
    alert(message) { alerts.push(message); }
  };
  if (bootstrap !== undefined) context.bootstrap = bootstrap;
  vm.runInNewContext(source, context, { filename: 'assets/js/script.js' });
  return { input, listeners, alerts, timers, submitted: () => submitted };
}

test('Fractional cart quantities are normalized before submitting', () => {
  const page = loadPage({ value: '2.9' });
  page.listeners.change();
  assert.equal(page.input.value, '2');
  assert.equal(page.submitted(), 1);
});

test('Empty cart quantities recover to the minimum', () => {
  const page = loadPage({ value: '' });
  page.listeners.change();
  assert.equal(page.input.value, '1');
  assert.equal(page.submitted(), 1);
});

test('Negative quantities recover to the minimum', () => {
  const page = loadPage({ value: '-4' });
  page.listeners.change();
  assert.equal(page.input.value, '1');
});

test('Quantities above stock clamp to stock and explain the limit', () => {
  const page = loadPage({ value: '100' });
  page.listeners.change();
  assert.equal(page.input.value, '5');
  assert.equal(page.alerts.length, 1);
  assert.match(page.alerts[0], /5/);
});

test('Quantity normalization also works on the product details form', () => {
  const page = loadPage({ value: '3.8', autoSubmit: false });
  page.listeners.change();
  assert.equal(page.input.value, '3');
  assert.equal(page.submitted(), 0);
});

test('Increment submits one valid quantity update', () => {
  const page = loadPage();
  page.listeners.plus();
  assert.equal(page.input.value, '3');
  assert.equal(page.submitted(), 1);
});

test('Increment at maximum stock does not submit', () => {
  const page = loadPage({ value: '5' });
  page.listeners.plus();
  assert.equal(page.input.value, '5');
  assert.equal(page.submitted(), 0);
  assert.equal(page.alerts.length, 1);
});

test('Decrement respects the quantity minimum', () => {
  const page = loadPage({ value: '1' });
  page.listeners.minus();
  assert.equal(page.input.value, '1');
  assert.equal(page.submitted(), 0);
});

test('Sold-out quantities cannot submit from any quantity control', () => {
  const page = loadPage({ value: '1', max: '0' });
  page.listeners.plus();
  page.listeners.minus();
  page.listeners.change();
  assert.equal(page.submitted(), 0);
});

test('Flash timer is safe when the Bootstrap CDN is unavailable', () => {
  const page = loadPage({ flash: { isConnected: true } });
  assert.doesNotThrow(() => page.timers[0]());
});

test('Flash timer ignores a message already dismissed by the user', () => {
  const page = loadPage({
    flash: { isConnected: false },
    bootstrap: { Alert: { getOrCreateInstance() { throw new Error('Detached message'); } } }
  });
  assert.doesNotThrow(() => page.timers[0]());
});

test('Flash timer closes an active Bootstrap alert', () => {
  let closed = 0;
  const page = loadPage({
    flash: { isConnected: true },
    bootstrap: { Alert: { getOrCreateInstance() { return { close() { closed++; } }; } } }
  });
  page.timers[0]();
  assert.equal(closed, 1);
});

console.log(`${passed} client behavior tests passed.`);
