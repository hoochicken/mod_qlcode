# Changelog

## 3.0.1 – 2026-11-29

- Fixed: the update server URL in the manifest pointed to branch `master` (the repo only has `main`).
- Fixed: `_jupdate` used `<element>qlcode</element>`; Joomla matches updates by `mod_qlcode`, so no update was ever offered.

## 3.0.0 – 2026-11-21

Joomla 5 and 6. Legacy `mod_qlcode.php`/`helper.php` replaced by a service provider, dispatcher and helpers;
see `CLAUDE.md` for the fixed bugs.
