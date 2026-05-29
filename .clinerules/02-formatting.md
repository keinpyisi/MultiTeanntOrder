# Formatting Profile

Respect this formatting profile:

- singleQuote: true
- trailingComma: all
- arrowParens: always
- semi: true
- printWidth: 120
- tabWidth: 2
- bracketSpacing: true
- useTabs: false
- proseWrap: preserve
- htmlWhitespaceSensitivity: ignore
- endOfLine: lf

## Blade formatting

For *.blade.php:
- parser: blade
- tabWidth: 2
- sortTailwindcssClasses: true
- wrapAttributes: auto
- sortHtmlAttributes: alphabetical

## Code generation constraints

- PHP code must be compatible with PHP 8.2.
- Use single quotes in PHP/JS where practical.
- Keep semicolons.
- Keep Blade output compatible with prettier-plugin-blade.
- Avoid malformed Blade directives or invalid mixed Blade/HTML nesting.