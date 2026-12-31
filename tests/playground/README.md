# End-to-end test on a clean WordPress (Playground)

Stack: latest WordPress (7.2 at the time of writing), the official H5P plugin and Plugin Check from WordPress.org (installed by `blueprint.json`), the H5P libraries of the 5 supported content types, and this plugin.

## 1. H5P libraries

`sh fetch-libs.sh` downloads the library packages of H5P.MultiChoice, H5P.TrueFalse, H5P.Blanks, H5P.Dialogcards and H5P.Accordion (each bundles its dependencies, e.g. H5P.AdvancedText, H5P.Question, H5P.JoubelUI) from the official H5P Hub API (`https://api.h5p.org/v1/content-types/<machine name>`) into `libs/` (not committed).

`test.js` installs them by opening `/accfh-tests/install-libs.php`, which does what the H5P plugin's *Libraries > Upload* form does (`H5PValidator::isValidPackage()` + `H5PStorage::savePackage()`, content skipped). It is idempotent. Installing through the H5P Hub inside Playground is not needed.

Note: a `runPHP` blueprint step that installs the libraries did not work (no output, nothing installed), so the install runs over HTTP as the logged-in admin.

## 2. Start Playground

Test the release package, not the working tree: extract `git archive HEAD` somewhere (e.g. `../pkg/lmsable-ai-content-creator-for-h5p`). In Git Bash prefix the command with `MSYS_NO_PATHCONV=1` and use Windows-style host paths (`C:/...`):

    npx @wp-playground/cli@latest server --php=8.3 --login --port=9410 --blueprint=./blueprint.json \
      --mount-dir <package>/lmsable-ai-content-creator-for-h5p /wordpress/wp-content/plugins/lmsable-ai-content-creator-for-h5p \
      --mount-dir <this directory> /wordpress/accfh-tests

Run it once with `--php=8.3` and once with `--php=7.4` (another port). The blueprint enables `WP_DEBUG` / `WP_DEBUG_LOG`.

## 3. Run

`npm i playwright` (and `npx playwright install chromium`, or set `CHROME_PATH` to a local Chrome/Chromium), then:

    BASE=http://127.0.0.1:9410 node test.js

For each content type it generates a prompt, pastes the sample chatbot answer from `fixtures/`, creates the content and checks that it renders in the H5P admin preview and on the front end (a post with `[h5p id="N"]`, created by `make-post.php`) without JavaScript console errors. It also creates a True/False in Polish and checks the Polish H5P labels, checks that text with a bare "<" (e.g. "< 8 characters", "x<5") is saved intact, that `"correct": "false"` is saved as false, that the last JSON is found in an answer with other text and braces, that a corrected answer without a code block is used and other JSON is ignored, that a warning is shown when H5P cannot prepare the preview, that "Copied." is shown only when the prompt was copied, that repeating an answer (a second click, a lost connection, a reload) does not save it twice, that errors in the brief are linked to their fields, that repeated answers and values of a wrong type are reported, that line breaks and paragraph tags do not join words, that tags can be answers, that a restricted H5P content type is refused for an editor and allowed for the admin (`helper.php`), that direct requests without a valid nonce or without the capability are refused, checks that invalid JSON, an unsupported type, missing fields, accidental blanks, the prompt itself and `"correct": "maybe"` are rejected with a clear message, and reads `debug.log` (`debuglog.php`). `EXTRA_REJECT=file1,file2` adds more payloads that must be rejected.

`node shots.js` retakes the WordPress.org screenshots into `shots/`; copy them to `.wordpress-org/`.

## 4. Plugin Check

Plugin Check is installed by the blueprint. Open *Tools > Plugin Check*, select *LMSable AI Content Creator for H5P* and run all categories (or `wp plugin check lmsable-ai-content-creator-for-h5p`). Run it against the release package: the working tree contains dev files (`.gitattributes`, `tests/`) that are reported as not permitted but are excluded from the ZIP.

On Windows, do not trust the admin screen in Playground: PHP_CodeSniffer fails there (php-wasm has no file locking, `LOCK_EX`), the screen still reports "Checks complete. No errors found." and the site is left with a fatal error (missing `object-cache.php`). Run Plugin Check on a regular WordPress install or through its CLI runner instead. Its runtime checks (enqueued scripts and styles) do not run in Playground either.

The helper PHP files in this directory (`install-libs.php`, `make-post.php`, `debuglog.php`, `helper.php`) are for the test site only and are not part of the plugin. They refuse to run (HTTP 403) unless `/wordpress/wp-content/accfh-playground-test.flag` exists; only `blueprint.json` creates that file.
