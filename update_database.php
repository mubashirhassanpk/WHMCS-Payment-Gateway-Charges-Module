<?php
/**
 * Database Update Script for Payment Gateway Charges Module
 * Run this once to add missing columns to existing installation
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

try {
    // Check if columns exist and add them if they don't
    if (!Capsule::schema()->hasColumn('mod_paymentgateway_charges', 'fixed_amount')) {
        Capsule::schema()->table('mod_paymentgateway_charges', function ($table) {
            $table->decimal('fixed_amount', 10, 2)->nullable();
        });
        echo "Added fixed_amount column<br>";
    }
    
    if (!Capsule::schema()->hasColumn('mod_paymentgateway_charges', 'charge_type')) {
        Capsule::schema()->table('mod_paymentgateway_charges', function ($table) {
            $table->enum('charge_type', ['percentage', 'fixed'])->default('percentage');
        });
        echo "Added charge_type column<br>";
    }
    
    echo "<div class='alert alert-success'>Database updated successfully! You can now use the enhanced features.</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error updating database: " . $e->getMessage() . "</div>";
}
?>
