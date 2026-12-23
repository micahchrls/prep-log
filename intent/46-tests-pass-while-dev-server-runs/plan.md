# Tests pass while the dev server is running

Issue: #46

## Acceptance criteria

- All tests pass while the dev server is running (`public/hot` exists).
- All tests pass while `bootstrap/ssr` exists.
- Server rendering stays on outside tests.
- No test file is edited.

## Plan

1. `config/inertia.php`: read `ssr.enabled` from `INERTIA_SSR_ENABLED`, on by default. This is how the package's own config does it.
2. `phpunit.xml`: set `INERTIA_SSR_ENABLED` to `false`, with a forced `env` entry and a `server` entry, like the other values that a shell variable must not override.

## Proof

The failing tests already exist: 18 fail while `public/hot` exists. No new test is needed, because they are the check.

## Risk

Tests no longer go through server rendering. None relied on it: CI has never had a rendering server.
