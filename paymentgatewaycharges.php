<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function paymentgatewaycharges_config() {
    return [
        'name' => 'Payment Gateway Charges',
        'description' => 'Display payment gateway charges with real-time calculation',
        'version' => '1.3',
        'author' => 'Your Name',
        'fields' => [
            'enabled' => [
                'FriendlyName' => 'Enable Module',
                'Type' => 'yesno',
                'Description' => 'Enable payment gateway charges display',
                'Default' => 'yes'
            ]
        ]
    ];
}

function paymentgatewaycharges_activate() {
    try {
        if (!Capsule::schema()->hasTable('mod_paymentgateway_charges')) {
            Capsule::schema()->create('mod_paymentgateway_charges', function ($table) {
                $table->increments('id');
                $table->string('gateway_name');
                $table->string('display_name');
                $table->decimal('provision_percentage', 5, 2);
                $table->boolean('active')->default(1);
            });

            $gateways = [
                ['gateway_name' => 'easypaisa', 'display_name' => 'EasyPaisa, JazzCash, Google Pay Or Pak Cards', 'provision_percentage' => 1.5, 'active' => 1],
                ['gateway_name' => 'banktransfer', 'display_name' => 'Bank Transfer (Offline)', 'provision_percentage' => 1.5, 'active' => 1],
                ['gateway_name' => 'creditcard', 'display_name' => 'Credit Card Or Debit Card', 'provision_percentage' => 2.9, 'active' => 1],
                ['gateway_name' => 'bitcoin', 'display_name' => 'Bitcoin Online', 'provision_percentage' => 3.5, 'active' => 1]
            ];

            foreach ($gateways as $gateway) {
                Capsule::table('mod_paymentgateway_charges')->insert($gateway);
            }
        }

        return ['status' => 'success', 'description' => 'Module activated successfully'];
    } catch (Exception $e) {
        return ['status' => 'error', 'description' => $e->getMessage()];
    }
}

function paymentgatewaycharges_deactivate() {
    try {
        Capsule::schema()->dropIfExists('mod_paymentgateway_charges');
        return ['status' => 'success', 'description' => 'Module deactivated'];
    } catch (Exception $e) {
        return ['status' => 'error', 'description' => $e->getMessage()];
    }
}

function paymentgatewaycharges_output($vars) {
    try {
        $charges = Capsule::table('mod_paymentgateway_charges')->get();
        
        echo '<h2>💳 Payment Gateway Charges</h2>';
        echo '<p>Manage payment gateway charges displayed to customers during checkout.</p>';
        
        // Handle form submissions
        if (isset($_POST['action']) && $_POST['action'] == 'save') {
            if (isset($_POST['charges'])) {
                foreach ($_POST['charges'] as $id => $data) {
                    Capsule::table('mod_paymentgateway_charges')
                        ->where('id', $id)
                        ->update([
                            'display_name' => $data['display_name'],
                            'provision_percentage' => $data['provision_percentage'],
                            'active' => isset($data['active']) ? 1 : 0
                        ]);
                }
                echo '<div class="alert alert-success">✅ Settings saved successfully!</div>';
                $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh
            }
        }
        
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            $gatewayName = trim($_POST['gateway_name']);
            $displayName = trim($_POST['display_name']);
            $provisionPercentage = floatval($_POST['provision_percentage']);
            
            if (!empty($gatewayName) && !empty($displayName) && $provisionPercentage >= 0) {
                Capsule::table('mod_paymentgateway_charges')->insert([
                    'gateway_name' => $gatewayName,
                    'display_name' => $displayName,
                    'provision_percentage' => $provisionPercentage,
                    'active' => isset($_POST['active']) ? 1 : 0
                ]);
                echo '<div class="alert alert-success">✅ New gateway added!</div>';
                $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh
            } else {
                echo '<div class="alert alert-danger">❌ Please fill all required fields!</div>';
            }
        }
        
        if (isset($_POST['action']) && $_POST['action'] == 'delete' && isset($_POST['gateway_id'])) {
            $gatewayId = intval($_POST['gateway_id']);
            $gateway = Capsule::table('mod_paymentgateway_charges')->where('id', $gatewayId)->first();
            
            if ($gateway) {
                Capsule::table('mod_paymentgateway_charges')->where('id', $gatewayId)->delete();
                echo '<div class="alert alert-success">✅ Gateway "' . htmlspecialchars($gateway->display_name) . '" deleted successfully!</div>';
                $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh
            } else {
                echo '<div class="alert alert-danger">❌ Gateway not found!</div>';
            }
        }
        
        // Real-time calculator
        echo '<div class="panel panel-info">';
        echo '<div class="panel-heading"><strong>💰 Real-Time Charges Calculator</strong></div>';
        echo '<div class="panel-body">';
        echo '<div style="margin-bottom: 15px;">';
        echo '<label><strong>Test Amount:</strong></label> ';
        echo '<input type="number" id="calculatorAmount" value="9000" style="width: 120px; padding: 8px; margin: 0 10px;" placeholder="Amount"> ';
        echo '<span><strong>PKR</strong></span>';
        echo '</div>';
        echo '<div id="calculatorResults"></div>';
        echo '</div></div>';
        
        // Instructions for bidirectional calculation
        echo '<div class="alert alert-info">';
        echo '<h4><i class="fa fa-info-circle"></i> How to Use Bidirectional Calculation:</h4>';
        echo '<ul style="margin: 10px 0 0 20px;">';
        echo '<li><strong>Enter Percentage</strong> → Manual Amount calculates automatically</li>';
        echo '<li><strong>Enter Manual Amount</strong> → Percentage calculates automatically</li>';
        echo '<li><strong>Change Test Amount</strong> → All calculations update instantly</li>';
        echo '</ul>';
        echo '</div>';
        
        // Main table with bidirectional calculation
        echo '<form method="post">';
        echo '<input type="hidden" name="action" value="save">';
        echo '<table class="table table-striped table-bordered" id="chargesTable">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Gateway</th>';
        echo '<th>Display Name</th>';
        echo '<th style="background: #e3f2fd;">📊 Provision %</th>';
        echo '<th style="background: #fff3cd;">💰 Manual Amount (PKR)</th>';
        echo '<th style="background: #d4edda;">💵 Calculated Result</th>';
        echo '<th>Active</th>';
        echo '<th style="background: #ffebee;">🗑️ Actions</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($charges as $charge) {
            $gatewayName = htmlspecialchars($charge->gateway_name);
            $displayName = htmlspecialchars($charge->display_name);
            $displayNameForJs = htmlspecialchars($charge->display_name, ENT_QUOTES);
            
            echo '<tr data-gateway="' . $charge->id . '">';
            echo '<td><code>' . $gatewayName . '</code></td>';
            echo '<td><input type="text" name="charges[' . $charge->id . '][display_name]" value="' . $displayName . '" class="form-control"></td>';
            echo '<td><input type="number" step="0.1" name="charges[' . $charge->id . '][provision_percentage]" value="' . $charge->provision_percentage . '" class="form-control provision-input" style="width:80px" data-gateway="' . $charge->id . '" placeholder="%"></td>';
            echo '<td><input type="number" step="0.01" name="charges[' . $charge->id . '][manual_amount]" value="" class="form-control manual-amount" style="width:100px" data-gateway="' . $charge->id . '" placeholder="PKR"></td>';
            echo '<td style="text-align: center; font-weight: bold; color: #dc3545; background: #d4edda;" class="calculated-result" data-gateway="' . $charge->id . '">Rs: 0 PKR</td>';
            echo '<td style="text-align: center;"><input type="checkbox" name="charges[' . $charge->id . '][active]" value="1"' . ($charge->active ? ' checked' : '') . '></td>';
            echo '<td style="text-align: center;">';
            echo '<button type="button" class="btn btn-danger btn-sm delete-gateway" data-id="' . $charge->id . '" data-name="' . $displayNameForJs . '" title="Delete Gateway">';
            echo '<i class="fa fa-trash"></i> Delete';
            echo '</button>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '<button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>';
        echo '</form>';
        
        // Add new gateway section
        echo '<hr>';
        echo '<div class="panel panel-success">';
        echo '<div class="panel-heading"><strong>➕ Add New Gateway</strong></div>';
        echo '<div class="panel-body">';
        echo '<form method="post">';
        echo '<input type="hidden" name="action" value="add">';
        echo '<div class="row">';
        echo '<div class="col-md-3"><label>Gateway Name:</label><input type="text" name="gateway_name" class="form-control" placeholder="paypal" required></div>';
        echo '<div class="col-md-4"><label>Display Name:</label><input type="text" name="display_name" class="form-control" placeholder="PayPal Online" required></div>';
        echo '<div class="col-md-2"><label>Provision %:</label><input type="number" step="0.1" name="provision_percentage" class="form-control" placeholder="2.5" required></div>';
        echo '<div class="col-md-2"><label>Active:</label><br><input type="checkbox" name="active" value="1" checked> Yes</div>';
        echo '<div class="col-md-1"><label>&nbsp;</label><br><button type="submit" class="btn btn-success">Add</button></div>';
        echo '</div>';
        echo '</form>';
        echo '</div></div>';
        
        ?>
        
        <!-- Delete confirmation modal (hidden form) -->
        <form id="deleteForm" method="post" style="display: none;">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="gateway_id" id="deleteGatewayId">
        </form>
        
        <script>
        $(document).ready(function() {
            var isUpdating = false; // Prevent infinite loops
            
            function calculateCharges() {
                var amount = parseFloat($("#calculatorAmount").val()) || 0;
                var resultsHtml = "";
                
                if (amount > 0) {
                    resultsHtml = "<strong>💰 Charges for Rs: " + amount.toLocaleString() + " PKR:</strong><br>";
                    resultsHtml += "<table class=\"table table-sm table-bordered\" style=\"margin-top: 10px;\">";
                    resultsHtml += "<tr><th>Gateway</th><th>Provision</th><th>Calculated</th></tr>";
                    
                    // Update each row
                    $(".provision-input").each(function() {
                        var gatewayId = $(this).data("gateway");
                        var percentage = parseFloat($(this).val()) || 0;
                        var calculated = Math.round((amount * percentage) / 100);
                        var displayName = $(this).closest("tr").find("input[type=text]").val();
                        
                        // Update the calculated result cell
                        $(".calculated-result[data-gateway=" + gatewayId + "]").html("Rs: " + calculated.toLocaleString() + " PKR (" + percentage + "%)");
                        
                        // Add to results
                        resultsHtml += "<tr>";
                        resultsHtml += "<td>" + displayName + "</td>";
                        resultsHtml += "<td style=\"text-align: center; color: green; font-weight: bold;\">+ " + percentage + "%</td>";
                        resultsHtml += "<td style=\"text-align: center; color: red; font-weight: bold;\">Rs: " + calculated.toLocaleString() + " PKR</td>";
                        resultsHtml += "</tr>";
                    });
                    
                    resultsHtml += "</table>";
                }
                
                $("#calculatorResults").html(resultsHtml);
            }
            
            // Calculate percentage from manual amount
            function calculatePercentageFromAmount(gatewayId, manualAmount) {
                if (isUpdating) return;
                
                var testAmount = parseFloat($("#calculatorAmount").val()) || 9000;
                if (testAmount > 0 && manualAmount > 0) {
                    var calculatedPercentage = (manualAmount / testAmount) * 100;
                    
                    isUpdating = true;
                    $(".provision-input[data-gateway=" + gatewayId + "]").val(calculatedPercentage.toFixed(2));
                    $(".calculated-result[data-gateway=" + gatewayId + "]").html("Rs: " + manualAmount.toLocaleString() + " PKR (" + calculatedPercentage.toFixed(2) + "%)");
                    isUpdating = false;
                    
                    calculateCharges(); // Update calculator results
                }
            }
            
            // Calculate amount from percentage
            function calculateAmountFromPercentage(gatewayId, percentage) {
                if (isUpdating) return;
                
                var testAmount = parseFloat($("#calculatorAmount").val()) || 9000;
                if (testAmount > 0 && percentage > 0) {
                    var calculatedAmount = Math.round((testAmount * percentage) / 100);
                    
                    isUpdating = true;
                    $(".manual-amount[data-gateway=" + gatewayId + "]").val(calculatedAmount);
                    $(".calculated-result[data-gateway=" + gatewayId + "]").html("Rs: " + calculatedAmount.toLocaleString() + " PKR (" + percentage + "%)");
                    isUpdating = false;
                }
            }
            
            // Event handlers
            $("#calculatorAmount").on("input", function() {
                calculateCharges();
                // Recalculate manual amounts based on current percentages
                $(".provision-input").each(function() {
                    var gatewayId = $(this).data("gateway");
                    var percentage = parseFloat($(this).val()) || 0;
                    if (percentage > 0) {
                        calculateAmountFromPercentage(gatewayId, percentage);
                    }
                });
            });
            
            // When percentage changes, calculate manual amount
            $(".provision-input").on("input", function() {
                var gatewayId = $(this).data("gateway");
                var percentage = parseFloat($(this).val()) || 0;
                calculateAmountFromPercentage(gatewayId, percentage);
            });
            
            // When manual amount changes, calculate percentage
            $(".manual-amount").on("input", function() {
                var gatewayId = $(this).data("gateway");
                var manualAmount = parseFloat($(this).val()) || 0;
                calculatePercentageFromAmount(gatewayId, manualAmount);
            });
            
            // Delete gateway handler
            $(".delete-gateway").on("click", function() {
                var gatewayId = $(this).data("id");
                var gatewayName = $(this).data("name");
                
                if (confirm("Are you sure you want to delete the gateway '" + gatewayName + "'?\n\nThis action cannot be undone.")) {
                    $("#deleteGatewayId").val(gatewayId);
                    $("#deleteForm").submit();
                }
            });
            
            // Initial calculation
            calculateCharges();
            
            // Initialize manual amounts based on current percentages
            $(".provision-input").each(function() {
                var gatewayId = $(this).data("gateway");
                var percentage = parseFloat($(this).val()) || 0;
                if (percentage > 0) {
                    calculateAmountFromPercentage(gatewayId, percentage);
                }
            });
        });
        </script>
        
        <?php
        
        // Static preview
        echo '<hr><h3>👁️ Client Preview (Rs 1,749)</h3>';
        echo '<div style="border: 2px solid #dc3545; border-radius: 5px; padding: 15px; background: #fff; max-width: 600px;">';
        echo '<h4 style="text-align: center; margin-bottom: 20px;">Payment Gateway Charges</h4>';
        echo '<table style="width: 100%; border-collapse: collapse;">';
        echo '<tr><th style="background: #f8f9fa; padding: 10px;">Name</th><th style="background: #f8f9fa; padding: 10px; text-align: center;">Provision</th><th style="background: #f8f9fa; padding: 10px; text-align: center;">Calculated</th></tr>';
        
        $previewTotal = 1749;
        $row = 0;
        foreach ($charges->where('active', 1) as $charge) {
            $calc = round(($previewTotal * $charge->provision_percentage) / 100);
            $bg = ($row % 2 == 0) ? '#fff' : '#f8f9fa';
            echo '<tr style="background: ' . $bg . ';">';
            echo '<td style="padding: 10px;">' . htmlspecialchars($charge->display_name) . '</td>';
            echo '<td style="padding: 10px; text-align: center; color: green; font-weight: bold;">+ ' . $charge->provision_percentage . '%</td>';
            echo '<td style="padding: 10px; text-align: center; color: red; font-weight: bold;">Rs: ' . number_format($calc) . ' PKR</td>';
            echo '</tr>';
            $row++;
        }
        echo '</table></div>';
        
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        echo '<div class="alert alert-info"><strong>Debug Info:</strong><br>';
        echo 'File: ' . $e->getFile() . '<br>';
        echo 'Line: ' . $e->getLine() . '<br>';
        echo 'Trace: <pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        echo '</div>';
    }
}
