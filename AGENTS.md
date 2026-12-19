# Agent Instructions

- Follow all guidelines in `.ai/guidelines/`
- Run `vendor/bin/pint` before committing PHP changes
- Run `composer stan` before committing PHP changes
- Run `composer test` (Pest, parallel) before committing
- Use Pest for testing, never PHPUnit directly
- Use factories for test data
- Follow Laravel conventions over custom solutions
