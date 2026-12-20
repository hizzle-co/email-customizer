const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const code = fs.readFileSync(process.argv[2] || `${__dirname}/../includes/assets/customizer-controls.js`, 'utf8');

/** Exercises the real click handler with controllable Customizer save completion. */
function scenario(overrides = {}) {
	const state = { saved: false, saving: false, changesetStatus: '', ...overrides };
	const handlers = {};
	const props = {};
	let resolve, reject, saves = 0;
	const element = (selector) => ({
		on(event, handler) { handlers[selector] = handler; return this; },
		appendTo() { return this; }, after() { return this; }, next() { return this; }, find(child) { return element(child); },
		text() { return this; }, attr() { return this; }, addClass() { return this; }, removeClass() { return this; },
		prop(key, value) { props[`${selector}:${key}`] = value; return this; }, val() { return 'dark'; },
	});
	const window = { location: '' };
	vm.runInNewContext(code, {
		jQuery: element, window, setTimeout: (callback) => { queue.push(callback); },
		email_customizer_i10n: { switcherURL: '/switch?template=%template%', saveError: 'Save failed' },
		wp: { customize: {
			state: (key) => ({ get: () => state[key] }),
			previewer: { save(args) {
				assert.equal(args.status, 'publish'); saves++;
				return { done(fn) { resolve = fn; return this; }, fail(fn) { reject = fn; return this; } };
			} },
		} },
	});
	const queue = [];
	const click = () => handlers['.email-customizer-change-theme-popup-submit']({ preventDefault() {} });
	return { state, props, window, click, saves: () => saves, fail: () => reject(),
		complete(status = 'publish') { resolve({ changeset_status: status }); queue.splice(0).forEach((fn) => fn()); } };
}

let test = scenario();
test.click();
assert.equal(test.window.location, '', 'must wait for save');
test.click();
assert.equal(test.saves(), 1, 'duplicate clicks do not save twice');
test.state.saved = true;
test.complete();
assert.equal(test.window.location, '/switch?template=dark');
test = scenario(); test.click(); test.fail();
assert.equal(test.window.location, '', 'save failure must prevent navigation');
assert.equal(test.props['input, button:disabled'], false);
assert.equal(test.props['.email-customizer-switch-error:hidden'], false);
test.click(); assert.equal(test.saves(), 2, 'failed saves can be retried');
test = scenario(); test.click(); test.complete();
assert.equal(test.window.location, '', 'edits during saving must prevent navigation');
test = scenario({ saved: true }); test.click();
assert.equal(test.saves(), 0); assert.equal(test.window.location, '/switch?template=dark');
test = scenario({ saved: true, changesetStatus: 'draft' }); test.click();
assert.equal(test.saves(), 1, 'pending changesets must be published before switching');
test.complete('draft'); assert.equal(test.window.location, '');
test = scenario({ saving: true }); test.click(); assert.equal(test.saves(), 0);
console.log('PASS: waits for saving, retries failures, blocks concurrent edits and duplicate saves, and publishes pending changesets.');
