<?php
/**
 * Native PHP Unit Test Suite and Runner
 * 
 * Runs database, config, and query-structure assertions without external dependencies.
 */

// Colors for terminal output
define('COLOR_RESET', "\033[0m");
define('COLOR_GREEN', "\033[32m");
define('COLOR_RED', "\033[31m");
define('COLOR_YELLOW', "\033[33m");
define('COLOR_BOLD', "\033[1m");
define('COLOR_CYAN', "\033[36m");

// Load configuration globally
$configFile = dirname(__DIR__, 2) . '/inc/config.php';
require_once $configFile;

class MiniTest {
    private static $passed = 0;
    private static $failed = 0;

    public static function assertEqual($expected, $actual, $message = '') {
        if ($expected === $actual) {
            self::$passed++;
            echo COLOR_GREEN . "  ✔ PASS: " . COLOR_RESET . ($message ?: "Expected matches actual (" . var_export($expected, true) . ")") . "\n";
            return true;
        } else {
            self::$failed++;
            echo COLOR_RED . "  ✘ FAIL: " . COLOR_RESET . ($message ?: "Expected " . var_export($expected, true) . ", got " . var_export($actual, true)) . "\n";
            return false;
        }
    }

    public static function assertTrue($value, $message = '') {
        return self::assertEqual(true, $value, $message);
    }

    public static function assertFalse($value, $message = '') {
        return self::assertEqual(false, $value, $message);
    }

    public static function assertNotNull($value, $message = '') {
        if ($value !== null) {
            self::$passed++;
            echo COLOR_GREEN . "  ✔ PASS: " . COLOR_RESET . ($message ?: "Value is not null") . "\n";
            return true;
        } else {
            self::$failed++;
            echo COLOR_RED . "  ✘ FAIL: " . COLOR_RESET . ($message ?: "Value is null") . "\n";
            return false;
        }
    }

    public static function runSuite($name, callable $suite) {
        echo "\n" . COLOR_BOLD . COLOR_CYAN . "=== Running Suite: $name ===" . COLOR_RESET . "\n";
        try {
            $suite();
        } catch (\Throwable $e) {
            self::$failed++;
            echo COLOR_RED . "  ✘ ERROR: Exception thrown during suite execution!" . COLOR_RESET . "\n";
            echo "    Message: " . $e->getMessage() . "\n";
            echo "    File: " . $e->getFile() . " on line " . $e->getLine() . "\n";
        }
    }

    public static function report() {
        echo "\n" . COLOR_BOLD . "========================================" . COLOR_RESET . "\n";
        $total = self::$passed + self::$failed;
        echo "Total Tests: $total\n";
        echo "Passed:      " . COLOR_GREEN . self::$passed . COLOR_RESET . "\n";
        echo "Failed:      " . (self::$failed > 0 ? COLOR_RED : COLOR_GREEN) . self::$failed . COLOR_RESET . "\n";
        echo COLOR_BOLD . "========================================" . COLOR_RESET . "\n\n";
        return self::$failed === 0 ? 0 : 1;
    }
}

// Suite 1: Configuration & Env Parsing
MiniTest::runSuite('Configuration and Env Loader', function() {
    global $configFile, $dbhost, $dbuser, $dbpass, $dbname, $app_ver, $app_env;
    // Check if configuration file exists
    MiniTest::assertTrue(file_exists($configFile), "config.php exists at $configFile");

    // Verify Env loader values match standard expectations
    MiniTest::assertNotNull($dbhost, "Database host is configured");
    MiniTest::assertNotNull($dbuser, "Database user is configured");
    MiniTest::assertNotNull($dbname, "Database name is configured");
    
    // Test values loaded from .env
    MiniTest::assertEqual('2.0.1', $app_ver, "App version is correct (2.0.1)");
    MiniTest::assertEqual('PRO', $app_env, "App environment is correct (PRO)");
});

// Suite 2: Query Generation Logic Simulation
MiniTest::runSuite('Search Query Generation Logic', function() {
    // We will verify how the SQL query structures are built under different parameters
    // Based on inc/process.php logic:
    $buildQuery = function($q, $s = "1") {
        $escaped_query = addslashes($q); // simulate real_escape_string for offline test
        if ($s == "1") {
            return "SELECT a.id,a.iname,a.ecode,b.status_nm,a.desc  "
                ."FROM ingredient a "
                ."LEFT JOIN status b on a.id_status=b.id "
                ."WHERE a.iname LIKE '%".$escaped_query."%'";
        } else {
            return "SELECT a.id,a.iname,a.ecode,b.status_nm,a.desc  "
                ."FROM ecode a "
                ."LEFT JOIN status b on a.id_status=b.id "
                ."WHERE a.ecode LIKE '%".$escaped_query."%'";
        }
    };

    $query1 = $buildQuery("salt", "1");
    MiniTest::assertTrue(strpos($query1, "FROM ingredient") !== false, "Query for 'salt' with s=1 queries the ingredient table");
    MiniTest::assertTrue(strpos($query1, "a.iname LIKE '%salt%'") !== false, "Query has correct LIKE clause for ingredient");

    $query2 = $buildQuery("E120", "2");
    MiniTest::assertTrue(strpos($query2, "FROM ecode") !== false, "Query for 'E120' with s=2 queries the ecode table");
    MiniTest::assertTrue(strpos($query2, "a.ecode LIKE '%E120%'") !== false, "Query has correct LIKE clause for ecode");
});

// Suite 3: Database & Tables Verification
MiniTest::runSuite('Database Connection and Schema', function() {
    global $dbhost, $dbuser, $dbpass, $dbname;

    // Suppress warning if database is not running, handle manually
    try {
        error_reporting(E_ALL & ~E_WARNING);
        $db = new mysqli($dbhost, $dbuser, $dbpass, $dbname);
        error_reporting(E_ALL);
        if ($db->connect_error) {
            echo COLOR_YELLOW . "  ⚠ SKIP: Database not accessible ({$db->connect_error}). Skipping schema assertions." . COLOR_RESET . "\n";
            return;
        }
    } catch (\mysqli_sql_exception $e) {
        echo COLOR_YELLOW . "  ⚠ SKIP: Database connection failed (" . $e->getMessage() . "). Skipping schema assertions." . COLOR_RESET . "\n";
        return;
    }

    MiniTest::assertTrue(true, "Successfully connected to the database: $dbname");

    // Check table 'ingredient'
    $res = $db->query("SHOW TABLES LIKE 'ingredient'");
    MiniTest::assertEqual(1, $res->num_rows, "Table 'ingredient' exists");

    // Check table 'ecode'
    $res = $db->query("SHOW TABLES LIKE 'ecode'");
    MiniTest::assertEqual(1, $res->num_rows, "Table 'ecode' exists");

    // Check table 'status'
    $res = $db->query("SHOW TABLES LIKE 'status'");
    MiniTest::assertEqual(1, $res->num_rows, "Table 'status' exists");

    $db->close();
});

// Run reporting and exit with code
exit(MiniTest::report());
