<?php
/**
 * Test Bootstrap File
 * MediVerse Project
 * 
 * Sets up testing environment
 */

// Define test mode
define('TEST_MODE', true);
define('DEBUG_MODE', true);
define('QUERY_MONITORING', true);

// Error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load required files
require_once __DIR__ . '/../includes/db_config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/Model.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/cache.php';
require_once __DIR__ . '/../includes/logger.php';
