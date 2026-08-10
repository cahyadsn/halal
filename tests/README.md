# Halal Project Tests

This directory contains native test suites for testing both backend (PHP) and frontend (JavaScript) code.

## Directory Structure

*   `php/runner.php`: The backend test runner that tests configuration parsing, search SQL construction, and database schemas.
*   `js/runner.html`: The frontend test runner that executes UI and DOM manipulation tests inside a browser environment.

## Running PHP Tests

Run the command-line test runner using:

```bash
php tests/php/runner.php
```

## Running JavaScript Tests

Open the test runner in any browser:

```
tests/js/runner.html
```
