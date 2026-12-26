# Keep one npm package from blocking the weekly updates

Issue: #82

## Acceptance criteria

- `oxc-transform-react` gets its own PR, so a clash can't block the other npm updates.
- The other 18 updates in #77 install and pass every check together.

## Plan

`dependabot.yml`: leave `oxc-transform-react` out of the npm group with `exclude-patterns`.

Considered: ignoring versions from 0.157. That limit goes out of date: React plugin 6.4.0 already accepts versions below 0.165, and a later one may need a newer version than the limit allows.

## Proof

- #77 fails at `npm install` with `ERESOLVE`: `@vitejs/plugin-react` 6.3.1 accepts `oxc-transform-react` below 0.157, and the PR has 0.163.
- The same updates with `oxc-transform-react` left at 0.156 install, build and pass the tests, the browser test, types, lint and `npm audit`.
- Dependabot's new PR can only be seen after this merges.

## Risk

Low: only Dependabot reads this file. Its separate PR for `oxc-transform-react` stays red until the React plugin on `main` accepts that version.
