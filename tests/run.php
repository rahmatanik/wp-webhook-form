<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../includes/class-form-logic.php';

use WPWF\Form_Logic as F;

$ok = ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hello', 'website' => ''];

test('accepts a valid submission', function () use ($ok) {
    $r = F::validate($ok, 0);
    eq(false, $r['spam']);
    eq([], $r['errors']);
    eq('Ana', $r['data']['name']);
});

test('honeypot marks spam', function () use ($ok) {
    eq(true, F::validate(array_merge($ok, ['website' => 'http://spam']), 0)['spam']);
    $bot = array_merge($ok, ['website' => 'x']);
    eq(true, F::validate($bot, 0)['spam']);
});

test('rejects missing name, bad email, long message', function () use ($ok) {
    eq(1, count(F::validate(array_merge($ok, ['name' => '']), 0)['errors']));
    eq(1, count(F::validate(array_merge($ok, ['email' => 'nope']), 0)['errors']));
    eq(1, count(F::validate(array_merge($ok, ['message' => str_repeat('a', 2001)]), 0)['errors']));
});

test('rate limits after five submissions', function () use ($ok) {
    eq([], F::validate($ok, 4)['errors']);
    eq(1, count(F::validate($ok, 5)['errors']));
});

test('webhook URLs must be public https', function () {
    eq(true, F::is_safe_webhook('https://hook.eu1.make.com/abc'));
    eq(false, F::is_safe_webhook('http://hook.example.com/abc'));
    eq(false, F::is_safe_webhook('https://localhost/x'));
    eq(false, F::is_safe_webhook('https://127.0.0.1/x'));
    eq(false, F::is_safe_webhook('https://192.168.1.5/x'));
    eq(false, F::is_safe_webhook('https://169.254.169.254/latest'));
    eq(false, F::is_safe_webhook('javascript:alert(1)'));
    eq(false, F::is_safe_webhook(''));
});

test('builds the JSON payload', function () use ($ok) {
    $p = F::payload(F::validate($ok, 0)['data'], 'https://site.test');
    eq('wp-webhook-form', $p['source']);
    eq('https://site.test', $p['site']);
});

done();
