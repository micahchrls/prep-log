# Send photos to Anthropic only on request

A person can have Claude review up to 6 progress photos. Prep Log then sends them to Anthropic, each time the person presses the button, and only after a consent for photos alone. We accepted that body photos leave the app, because no other part of it can describe them, and made it as narrow as we could.

## Considered options

- **The coach's consent for both:** rejected. People agreed to share logs, and a photo of a body is far more private.
- **A review of every new photo:** rejected. Nobody should send a photo without meaning to.
- **A model on our own server:** rejected. It needs hardware that the Starter plan doesn't have, and we found no reason to trust its estimates more.

## Consequences

- **Anthropic holds the photos for a while.** It [deletes requests within 30 days](https://privacy.claude.com/en/articles/7996866-how-long-do-you-store-my-organization-s-data), and can keep content that its safety checks flag for up to 2 years. The consent says so. Turning reviews off doesn't recall a photo.
- **Only the photos, poses and dates are sent.** A photo can still show a face or a room, so the app advises leaving them out.
- **A review informs and nothing else.** No target, check-in or coach request reads it, as in [ADR 0001](0001-rules-set-targets-not-the-coach.md).
- **An unsuitable review shows one kind message without a reason**, for example when someone may be underweight. A guess about someone's health could do harm.
- **Someone tracking only gets no reviews**, and the server refuses them.
- **A review can cost up to about 21 cents**, taken from the coach's monthly budget. Images are reserved at Anthropic's [documented rate](https://platform.claude.com/docs/en/build-with-claude/vision).
- **No real photo was sent while building it.** The tests use fake answers, so the owner tries it first.
