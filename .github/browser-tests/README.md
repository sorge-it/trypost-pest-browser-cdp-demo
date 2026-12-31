# The browser tests of TryPost with two packages

This demo fork runs the browser tests of [TryPost](https://github.com/trypostit/trypost) with
[pest-plugin-browser](https://github.com/pestphp/pest-plugin-browser) and with
[pest-plugin-browser-cdp](https://github.com/sorge-it/pest-plugin-browser-cdp).

- **The original** is TryPost at commit
  [`42e7a2c63b`](https://github.com/trypostit/trypost/commit/42e7a2c63bdbe1bcf9a00db7d1154f7969d11316), cloned from its own repository.
- **The fork** is one commit on top of it. In `composer.json` and `composer.lock`, that commit
  replaces pest-plugin-browser with pest-plugin-browser-cdp v1.2.0 from Packagist. It adds the
  notice at the top of the README and this directory. It replaces the workflows of the original with
  [its own](../workflows/browser-tests.yml). It changes no test and no application code.
- **Both runs** use the same machine, one after the other, with 4 processes, 4 CPUs and the same
  version of `chrome-headless-shell`.

## Run it yourself

You need Git, `make` and Docker with at least 4 CPUs and 8 GB of memory. In a clone of this fork, run:

```sh
make -C .github/browser-tests
```

It builds an image for each package, runs the tests with each and prints the comparison. The logs,
the JUnit reports and the measurements are then in `.github/browser-tests/output/`.

## Read the comparison

[Each run of the workflow](https://github.com/sorge-it/trypost-pest-browser-cdp-demo/actions/workflows/browser-tests.yml) shows the
comparison in its summary. The CPU time is that of the container, with PostgreSQL and Redis. The
peak memory is that of Pest and the processes it starts. Each package runs once, so compare several
runs of the workflow before you rely on a small difference.

The workflow fails when a test fails only with pest-plugin-browser-cdp and this file does not
explain why. It also fails when a test is missing from the run with pest-plugin-browser-cdp, or when
no test passes with both. A test that skips itself, such as by the time of day, is only listed. A
newer commit of TryPost first goes to the branch `candidate`. It becomes the default
branch `pest-plugin-browser-cdp` after the workflow passes.

## Tests that can fail only with pest-plugin-browser-cdp

- `Browser\App\LinkCardPreviewTest › a pending response cannot overwrite a newer card or revive a removed url`:
  the test itself uses `Amp\DeferredFuture`. pest-plugin-browser installs Amp; pest-plugin-browser-cdp
  does not need it, so the class is missing.
- `Browser\App\WorkspaceInsightsTest › dashboard refreshes when the first analytics snapshot arrives after opening the page`:
  the test waits in one script for new data, which the page asks for every 15 s. The timeout of the
  test suite is also 15 s, so the script times out. pest-plugin-browser then runs the script once
  more, and the data is there. pest-plugin-browser-cdp does not repeat a script that timed out, as
  the script may already have changed the page: see "Slow scripts" in
  [its README](https://github.com/sorge-it/pest-plugin-browser-cdp#differences-on-purpose).


## Tests that can fail with either package

- `Browser\App\ComposerSharedDataTest › a new mastodon post starts public` and
  `Browser\App\ComposerSharedDataTest › a new mastodon post keeps the visibility picked for it`:
  the test gives its Mastodon account a random UUID as the id, and TryPost asks mastodon.social for
  the posts of that id. Mastodon reads the digits at the start of a UUID as an account number. When
  such an account exists, TryPost imports its posts, and the test finds more than its one post.
- `Browser\App\ComposerUnsavedChangesTest › save and reconnect leaves a new approval request intact when the editor is stale`:
  400 ms after the page loads, TryPost shows a card at the bottom right, over the second post of the
  list. The post of the test is the second one when the clock moves on by a second between the two
  posts. The test then passes only when its click comes before the card.

## License

TryPost is under the
[GNU Affero General Public License v3.0](https://github.com/trypostit/trypost/blob/42e7a2c63bdbe1bcf9a00db7d1154f7969d11316/LICENSE.md), and
so is this fork.
pest-plugin-browser-cdp has
[its own licenses](https://github.com/sorge-it/pest-plugin-browser-cdp#license).
