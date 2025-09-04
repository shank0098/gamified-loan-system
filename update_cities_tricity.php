<?php
/**
 * Update cities to focus on Tricity (Chandigarh, Panchkula, Mohali)
 */

require_once 'config/database.php';

try {
    echo "Updating cities to focus on Tricity...\n\n";
    
    $db = getDB();
    
    // Clear existing cities
    echo "=== CLEARING EXISTING CITIES ===\n";
    $result = $db->exec("DELETE FROM cities");
    echo "✓ Removed $result existing cities\n\n";
    
    // Add Tricity cities
    echo "=== ADDING TRICITY CITIES ===\n";
    $tricityCities = [
        ['Chandigarh', 'Chandigarh', 'India'],
        ['Panchkula', 'Haryana', 'India'],
        ['Mohali', 'Punjab', 'India'],
        // Adding a few nearby cities for expansion
        ['Zirakpur', 'Punjab', 'India'],
        ['Kharar', 'Punjab', 'India'],
        ['Derabassi', 'Punjab', 'India']
    ];
    
    $stmt = $db->prepare("INSERT INTO cities (name, state, country) VALUES (?, ?, ?)");
    $addedCount = 0;
    
    foreach ($tricityCities as $city) {
        try {
            $stmt->execute([$city[0], $city[1], $city[2]]);
            echo "✓ Added: {$city[0]}, {$city[1]}\n";
            $addedCount++;
        } catch (PDOException $e) {
            echo "✗ Error adding city {$city[0]}: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "🎉 Cities updated successfully!\n";
    echo "Added $addedCount cities focused on Tricity area.\n";
    echo "Main cities: Chandigarh, Panchkula, Mohali\n";
    echo str_repeat("=", 50) . "\n";
    
    // Display current cities
    echo "\n=== CURRENT CITIES IN DATABASE ===\n";
    $cities = $db->query("SELECT name, state FROM cities ORDER BY name")->fetchAll();
    foreach ($cities as $city) {
        echo "• {$city['name']}, {$city['state']}\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>