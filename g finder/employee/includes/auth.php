<?php
require_once __DIR__ . '/../../includes/auth-functions.php';

requireRole(['employee', 'admin'], '../employee/login.php');
