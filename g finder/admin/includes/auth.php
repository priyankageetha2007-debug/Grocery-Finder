<?php
/**
 * Administrator Authentication Guard
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/../../includes/auth-functions.php';
require_once __DIR__ . '/../../includes/functions.php';

// Enforce strict Administrator role
requireRole(['admin'], '../admin/login.php');
