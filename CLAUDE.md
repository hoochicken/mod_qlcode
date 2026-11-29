# mod_qlcode – notes for Claude

Site module that prints HTML/JS/CSS from its options or executes it as PHP. User documentation: `README.md`.
Executing admin-entered PHP is the purpose of the module – don't "fix" that, but keep it to the
temp-file mechanism below.

## Structure

- Joomla 4+ module, namespace `Hoochicken\Module\Qlcode` (+ `\Site`), `services/provider.php`
  (dispatcher factory only, no helper factory).
- `src/Dispatcher/Dispatcher.php`:
  - `getLayoutData()` adds `php`, `code` (cleaned), `codeParams` (object), `filenameTemp` to Joomla's
    `module`, `app`, `input`, `params`, `template`
  - with PHP on, writes the code to a temp file in the Joomla `tmp_path` (`PhpFile`)
  - `dispatch()` wraps `parent::dispatch()` in `try/finally` to delete the file
- `tmpl/default.php`: prints the code or `include`s the temp file. The include happens in the layout
  on purpose: the PHP code runs in the layout scope and sees exactly the layout variables, as in 2.x.
  Do not move the include into a class method (would change `$this` and the variables).
- `src/Helper/PhpFile.php`: create / delete the temp file; also deletes in `__destruct()`.
- `src/Helper/CodeCleaner.php`: option "Clean code" (0 none, 1 `<script>`, 2 `<style>`, 3 everywhere).
- `src/Helper/CodeParams.php`: option "Params" → object; accepts JSON strings and already decoded
  objects/arrays (plg_content_qlmodule passes `JSON{…}` attributes decoded).
- Language files without tag prefix, en-GB and de-DE with the same keys.
- Manifest default `cache` = 0 (output is usually per visitor).

## Tests

```sh
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/modules/mod_qlcode webserver vendor/bin/phpunit
```

- `Helper/*Test`: cleaner modes, params parsing (incl. invalid JSON), temp file lifecycle.
- `Template/TemplateTest`: renders `tmpl/default.php` like `AbstractModuleDispatcher::dispatch()` does
  (extract + require) and checks the variables seen by the PHP code and early `return`.
- `Package/PackageTest`: manifest ↔ files, version = `_jupdate` (Joomla `(5|6)\..*`), language keys,
  caching default, legacy files gone, PHP lint.

## Changes in 3.0.1

Update server fixed: the manifest pointed to branch `master` (the repo has only `main`), and `_jupdate`
used `<element>qlcode</element>` instead of `mod_qlcode` – Joomla never offered an update.

## Changes in 3.0.0 (vs. 2.x)

Legacy `mod_qlcode.php`/`helper.php` replaced. Fixed: "Clean code → JavaScript/CSS" returned an empty
string as soon as a `<script>`/`<style>` block existed; invalid "Params" JSON caused a TypeError; temp
files stayed in `tmp/` when the code threw. The hard-coded debug hook (`$moduleIdToBeDebugged`,
`tmp/mod_qlcode_test.php`) was removed.
