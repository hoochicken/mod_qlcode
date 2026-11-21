# mod_qlcode

Joomla module that outputs HTML, JavaScript, CSS – or executes PHP – entered in the module options.

## Options

- **Code**: the code. Without PHP it is printed as it is.
- **PHP**: execute the code as PHP. Write it like a PHP file: start PHP with `<?php`, HTML outside of
  `<?php … ?>` is printed. `return;` ends the code early.
- **Clean code**: remove line breaks (`<br>`) an editor added – inside `<script>` blocks, inside
  `<style>` blocks or everywhere.
- **Params** (tab *Rarely useful*): JSON, available as object `$codeParams` in the PHP code;
  **Replace quotes** allows single quotes (`{'a':'b'}`).
- **Caching** (tab *Advanced*): off by default, as PHP output is usually different per visitor.

## Variables in the PHP code

| Variable | Content |
|---|---|
| `$module` | the module object (`id`, `title`, `position`, …) |
| `$params` | the module params (`Joomla\Registry\Registry`) |
| `$codeParams` | option *Params* as object |
| `$app`, `$input` | the application and the request input |
| `$template` | the current template |

Example:

```php
<?php
$name = $codeParams->name ?? 'World';
echo '<p>Hello ' . htmlspecialchars($name) . ' from module ' . (int) $module->id . '</p>';
```

Remember to escape everything that comes from the request or from cookies with `htmlspecialchars()`.

## Together with plg_content_qlmodule

plg_content_qlmodule can place the module in an article and override `codeParams` per tag:

```
{qlmodule qlmoduleId="5" codeParams="{'name':'Jane'}" /}
```

## Security

Whoever may edit modules can run any PHP code on the server with this module. Only give module edit
permissions to people you trust with the server.

The code is written to a temporary file in Joomla's tmp folder, included and deleted right after.

## Requirements

Joomla 5 or 6, PHP 8.1+

## Development

```sh
composer install
vendor/bin/phpunit            # needs a Joomla installation: the surrounding site or JOOMLA_ROOT=/path/to/joomla
vendor/bin/php-cs-fixer fix
```

## What about a coffee ..

I love coding. My extensions are for free. Wanna say thanks? You're welcome!
<https://www.buymeacoffee.com/mareikeRiegel>
