# Update packages with known security problems

Issue: #60

## Acceptance criteria

- `composer audit` reports no known security problems.
- Only the affected packages change, plus what they need.
- All tests and checks pass, and no test is edited.
- Sign-up and email verification still work in a production build behind a proxy.

## Plan

Update the 9 packages that `composer audit` names, with `--minimal-changes`: Guzzle, CommonMark and seven Symfony packages. Guzzle's fix also needs `guzzlehttp/psr7` 3.7.0. `composer.json` stays the same.

## Proof

`composer audit` is the failing check: 36 advisories before, none after. The existing tests cover behaviour, and a production build covers proxies, secure cookies and signed links.

## Risk

Low: these are patch and minor releases. The coach streams through Guzzle, which moves two minor versions. Its tests pass, but no real Anthropic call has been made yet.
