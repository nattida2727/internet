<?php

if (!function_exists('write_log')) {
    function write_log($conn, $target_username, $action_type, $details = null)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $admin_name = $_SESSION['admin_username'] ?? 'System';

        $sql = "INSERT INTO user_logs 
                (target_username, action_type, admin_name, details) 
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ssss", $target_username, $action_type, $admin_name, $details);
            $stmt->execute();
            $stmt->close();
        }   
        return true;
    }   
}