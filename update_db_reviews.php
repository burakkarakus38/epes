<?php
require_once 'config/db.php';

try {
    echo "Updating 'reviews' table structure...<br>";

    // Array of columns to add
    $columns = [
        "technical_score TINYINT DEFAULT 0",
        "communication_score TINYINT DEFAULT 0",
        "teamwork_score TINYINT DEFAULT 0",
        "punctuality_score TINYINT DEFAULT 0",
        "problem_solving_score TINYINT DEFAULT 0"
    ];

    foreach ($columns as $colDef) {
        // Check if column exists (optional for robustness, but simple TRY-CATCH works for ALTER)
        // We'll just try to ADD. If it exists, it might throw error, we catch it.
        try {
            $colName = explode(' ', $colDef)[0];
            $sql = "ALTER TABLE reviews ADD COLUMN $colDef";
            $pdo->exec($sql);
            echo "Added column: $colName <br>";
        } catch (PDOException $e) {
            echo "Skipped/Error adding $colDef (might already exist): " . $e->getMessage() . "<br>";
        }
    }

    echo "Database update completed.";

} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>
