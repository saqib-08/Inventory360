<?php
/**
 * Database Connection File
 * Include this file to get a $conn mysqli connection object
 */

$SERVICE_NAME = "localhost";
$USER_NAME = "root";
$PASSWORD = "";
$DATABASE_NAME = "inventory_management_system";

$conn = new mysqli($SERVICE_NAME, $USER_NAME, $PASSWORD, $DATABASE_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for proper character encoding
$conn->set_charset("utf8mb4");
?>