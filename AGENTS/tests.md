# How to Write Tests

PHPUnit tests are located in `tests/unit/tests/`.

`src/Container.php` is external code and does not need test coverage.

## Instructions

- Structure of files should follow `src/*`.
- Test class should end with `*__Test.php` and extend `\KamaClickCounter\KCCTestCase`.
- Each test case method name pattern `test__{covered_method}__{additional_description}`. Do not add `{additional_description}` if not needed.
- See `tests/unit/Counter__Test.php` for example.

## Tests Runtime

This project uses `doiftrue/unitest-wp-copy` with `WP_Mock` for PHPUnit tests.

Run tests with `make phpunit` or `composer test` inside container.

Before writing or changing tests:

1. Read `vendor/doiftrue/unitest-wp-copy/README.md` to understand the test runtime.
2. Check `vendor/doiftrue/unitest-wp-copy/SYMBOLS-INFO.md` for the WordPress functions and classes available in the runtime. Its first section lists runtime-adapted classes (like `\Unitest_WP_Copy\wpdb__Runtime`) with their public methods — use or extend them instead of WP_Mock.
3. Use `WP_Mock` when a runtime function listed as mockable needs to be mocked.
