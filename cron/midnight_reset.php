<?php
/**
 * MIDNIGHT RESET CRON JOB FOR XAMPP WINDOWS
 * This script resets all daily_schedules.is_active from 0 to 1 for the new day
 */

// Set up error reporting
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/cron_errors.log');

// Include database configuration (adjust path for your structure)
require_once __DIR__ . '/../config/database.php';

// Set default timezone
date_default_timezone_set('Africa/Kigali');

function performMidnightReset(PDO $pdo): bool {
    try {
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        
        echo "MIDNIGHT RESET STARTED at {$now}\n";
        
        $pdo->beginTransaction();
        
        // Reset ALL daily_schedules is_active to 1 for new day
        $stmt1 = $pdo->prepare("
            UPDATE daily_schedules 
            SET is_active = 1,
                updated_at = ?
            WHERE is_active = 0
        ");
        $result1 = $stmt1->execute([$now]);
        $reactivatedSchedules = $stmt1->rowCount();
        
        echo "Reactivated {$reactivatedSchedules} daily schedules (is_active = 0 → 1)\n";
        
        // Reset all trips to active for new day
        $stmt2 = $pdo->prepare("
            UPDATE trips 
            SET is_active = 1,
                trip_status = 'scheduled',
                updated_at = ?
            WHERE is_active = 0
              AND trip_status = 'completed'
        ");
        $result2 = $stmt2->execute([$now]);
        $reactivatedTrips = $stmt2->rowCount();
        
        echo "Reactivated {$reactivatedTrips} trips (is_active = 0 → 1)\n";
        
        $pdo->commit();
        
        echo "MIDNIGHT RESET COMPLETED SUCCESSFULLY at " . date('Y-m-d H:i:s') . "\n";
        echo "Summary: {$reactivatedSchedules} schedules reactivated, {$reactivatedTrips} trips reactivated\n";
        echo "----------------------------------------\n";
        
        return true;
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $error = "MIDNIGHT RESET FAILED: " . $e->getMessage() . "\n";
        echo $error;
        error_log($error);
        return false;
    }
}

// Run the reset
try {
    echo "=== DAILY SCHEDULE RESET ===\n";
    echo "Started at: " . date('Y-m-d H:i:s T') . "\n";
    
    $success = performMidnightReset($pdo);
    
    if ($success) {
        echo "Reset completed successfully!\n";
    } else {
        echo "Reset failed!\n";
    }
    
} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
    error_log("Midnight reset fatal error: " . $e->getMessage());
}
?>