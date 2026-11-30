<?php
/**
 * Include this at the top of every protected page.
 * It loads helpers, starts the session and verifies the CSRF token on POST.
 * After including, call require_role('admin') / require_role('admin','staff') / require_role('customer').
 */
require_once __DIR__ . '/functions.php';
csrf_check();
