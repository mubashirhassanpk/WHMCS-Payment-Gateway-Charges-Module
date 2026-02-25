<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function paymentgatewaycharges_config() {
    return [
        'name' => 'Payment Gateway Charges',
        'description' => 'Display payment gateway charges to customers',
        'version' => '1.1',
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
        Capsule::schema()->dropIfExists('mod_paymentgateway_charges');
        
        Capsule::schema()->create('mod_paymentgateway_charges', function ($table) {
            $table->increments('id');
            $table->string('gateway_name');
            $table->string('display_name');
            $table->decimal('provision_percentage', 5, 2);
            $table->decimal('fixed_amount', 10, 2)->nullable();
            $table->enum('charge_type', ['percentage', 'fixed'])->default('percentage');
            $table->boolean('active')->default(1);
        });

        $gateways = [
            ['gateway_name' => 'easypaisa', 'display_name' => 'EasyPaisa, JazzCash, Google Pay Or Pak Cards', 'provision_percentage' => 1.5, 'charge_type' => 'percentage', 'active' => 1],
            ['gateway_name' => 'banktransfer', 'display_name' => 'Bank Transfer (Offline)', 'provision_percentage' => 1.5, 'charge_type' => 'percentage', 'active' => 1],
            ['gateway_name' => 'creditcard', 'display_name' => 'Credit Card Or Debit Card', 'provision_percentage' => 2.9, 'charge_type' => 'percentage', 'active' => 1],
            ['gateway_name' => 'bitcoin', 'display_name' => 'Bitcoin Online', 'provision_percentage' => 3.5, 'charge_type' => 'percentage', 'active' => 1]
        ];

        foreach ($gateways as $gateway) {
            Capsule::table('mod_paymentgateway_charges')->insert($gateway);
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
        
        echo '<h2>Payment Gateway Charges</h2>';
        echo '<p>Manage payment gateway charges displayed to customers.</p>';
        
        if (isset($_POST['action']) && $_POST['action'] == 'save') {
            if (isset($_POST['charges'])) {
                foreach ($_POST['charges'] as $id => $data) {
                    Capsule::table('mod_paymentgateway_charges')
                        ->where('id', $id)
                        ->update([
                            'display_name' => $data['display_name'],
                            'provision_percentage' => $data['provision_percentage'],
                            'fixed_amount' => !empty($data['fixed_amount']) ? $data['fixed_amount'] : null,
                            'charge_type' => $data['charge_type'],
                            'active' => isset($data['active']) ? 1 : 0
                        ]);
                }
                echo '<div class="alert alert-success">Settings saved!</div>';
                $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh data
            }
        }
        
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            Capsule::table('mod_paymentgateway_charges')->insert([
                'gateway_name' => $_POST['gateway_name'],
                'display_name' => $_POST['display_name'],
                'provision_percentage' => $_POST['provision_percentage'],
                'fixed_amount' => !empty($_POST['fixed_amount']) ? $_POST['fixed_amount'] : null,
                'charge_type' => $_POST['charge_type'],
                'active' => isset($_POST['active']) ? 1 : 0
            ]);
            echo '<div class="alert alert-success">New gateway added!</div>';
            $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh data
        }
        
        // Calculator section
        $sampleAmount = isset($_POST['sample_amount']) ? $_POST['sample_amount'] : 9000;
        echo '<div class="panel panel-info">';
        echo '<div class="panel-heading"><strong>💰 Calculate Charges For Amount</strong></div>';
        echo '<div class="panel-body">';
        echo '<form method="post" style="display: inline;">';
        echo '<div class="form-inline">';
        echo '<label>Test Amount: </label> ';
        echo '<input type="number" name="sample_amount" value="' . $sampleAmount . '" class="form-control" style="width: 120px; display: inline-block;"> ';
        echo '<span>PKR</span> ';
        echo '<button type="submit" class="btn btn-info">Calculate</button>';
        echo '</div>';
        echo '</form>';
        echo '</div></div>';
        
        echo '<form method="post">';
        echo '<input type="hidden" name="action" value="save">';
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Gateway</th>';
        echo '<th>Display Name</th>';
        echo '<th>Charge Type</th>';
        echo '<th>Provision %</th>';
        echo '<th>Fixed Amount (PKR)</th>';
        echo '<th style="background: #fff3cd;">💵 Calculated (Rs ' . number_format($sampleAmount) . ')</th>';
        echo '<th>Active</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($charges as $charge) {
            $chargeType = isset($charge->charge_type) ? $charge->charge_type : 'percentage';
            $fixedAmount = isset($charge->fixed_amount) ? $charge->fixed_amount : '';
            
            if ($chargeType == 'fixed' && $fixedAmount > 0) {
                $calculatedAmount = $fixedAmount;
                $displayText = 'Rs: ' . number_format($calculatedAmount) . ' PKR (Fixed)';
            } else {
                $calculatedAmount = round(($sampleAmount * $charge->provision_percentage) / 100);
                $displayText = 'Rs: ' . number_format($calculatedAmount) . ' PKR (' . $charge->provision_percentage . '%)';
            }
            
            echo '<tr>';
            echo '<td><code>' . htmlspecialchars($charge->gateway_name) . '</code></td>';
            echo '<td><input type="text" name="charges[' . $charge->id . '][display_name]" value="' . htmlspecialchars($charge->display_name) . '" class="form-control"></td>';
            
            echo '<td>';
            echo '<select name="charges[' . $charge->id . '][charge_type]" class="form-control" style="width: 100px;">';
            echo '<option value="percentage"' . ($chargeType == 'percentage' ? ' selected' : '') . '>Percentage</option>';
            echo '<option value="fixed"' . ($chargeType == 'fixed' ? ' selected' : '') . '>Fixed</option>';
            echo '</select>';
            echo '</td>';
            
            echo '<td><input type="number" step="0.1" name="charges[' . $charge->id . '][provision_percentage]" value="' . $charge->provision_percentage . '" class="form-control" style="width:80px"></td>';
            echo '<td><input type="number" step="0.01" name="charges[' . $charge->id . '][fixed_amount]" value="' . $fixedAmount . '" class="form-control" style="width:100px" placeholder="Optional"></td>';
            
            echo '<td style="text-align: center; font-weight: bold; color: #dc3545; background: #fff3cd;">' . $displayText . '</td>';
            
            echo '<td style="text-align: center;"><input type="checkbox" name="charges[' . $charge->id . '][active]" value="1"' . ($charge->active ? ' checked' : '') . '></td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '<button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>';
        echo '</form>';
        
        // Add new gateway section
        echo '<hr>';
        echo '<div class="panel panel-success">';
        echo '<div class="panel-heading"><strong>➕ Add New Gateway</strong></div>';
        echo '<div class="panel-body">';
        echo '<form method="post" class="form-horizontal">';
        echo '<input type="hidden" name="action" value="add">';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Gateway Name:</label>';
        echo '<div class="col-sm-3"><input type="text" name="gateway_name" class="form-control" placeholder="paypal" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Display Name:</label>';
        echo '<div class="col-sm-5"><input type="text" name="display_name" class="form-control" placeholder="PayPal Online Payment" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Charge Type:</label>';
        echo '<div class="col-sm-2">';
        echo '<select name="charge_type" class="form-control">';
        echo '<option value="percentage">Percentage</option>';
        echo '<option value="fixed">Fixed Amount</option>';
        echo '</select>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Provision %:</label>';
        echo '<div class="col-sm-2"><input type="number" step="0.1" name="provision_percentage" class="form-control" placeholder="2.5" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Fixed Amount:</label>';
        echo '<div class="col-sm-2"><input type="number" step="0.01" name="fixed_amount" class="form-control" placeholder="50.00"></div>';
        echo '<div class="col-sm-3"><span class="help-block">PKR (Optional, only for fixed type)</span></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<div class="col-sm-offset-2 col-sm-10">';
        echo '<label><input type="checkbox" name="active" value="1" checked> Active</label>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<div class="col-sm-offset-2 col-sm-10">';
        echo '<button type="submit" class="btn btn-success">➕ Add Gateway</button>';
        echo '</div>';
        echo '</div>';
        
        echo '</form>';
        echo '</div>';
        echo '</div>';
        
        // Enhanced preview
        echo '<hr>';
        echo '<div class="panel panel-warning">';
        echo '<div class="panel-heading"><strong>👁️ Client View Preview</strong></div>';
        echo '<div class="panel-body">';
        echo '<p>This is how customers will see the charges table during checkout:</p>';
        
        echo '<div style="border: 2px solid #dc3545; border-radius: 5px; padding: 15px; background: #fff; max-width: 700px;">';
        echo '<h4 style="text-align: center; margin-bottom: 20px; color: #333; font-weight: 600;">Payment Gateway Charges</h4>';
        echo '<table style="width: 100%; border-collapse: collapse;">';
        echo '<thead>';
        echo '<tr>';
        echo '<th style="background: #f8f9fa; padding: 12px; border-bottom: 1px solid #dee2e6; font-weight: 600;">Name</th>';
        echo '<th style="background: #f8f9fa; padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 600;">Provision</th>';
        echo '<th style="background: #f8f9fa; padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 600;">Calculated</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        $previewTotal = 1749;
        $rowIndex = 0;
        foreach ($charges->where('active', 1) as $charge) {
            $chargeType = isset($charge->charge_type) ? $charge->charge_type : 'percentage';
            $fixedAmount = isset($charge->fixed_amount) ? $charge->fixed_amount : 0;
            
            if ($chargeType == 'fixed' && $fixedAmount > 0) {
                $calculatedCharge = $fixedAmount;
                $provisionText = 'Fixed';
            } else {
                $calculatedCharge = round(($previewTotal * $charge->provision_percentage) / 100);
                $provisionText = '+ ' . number_format($charge->provision_percentage, 1) . '%';
            }
            
            $backgroundColor = ($rowIndex % 2 == 0) ? '#ffffff' : '#f8f9fa';
            
            echo '<tr style="background-color: ' . $backgroundColor . ';">';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;">' . htmlspecialchars($charge->display_name) . '</td>';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #28a745;">' . $provisionText . '</td>';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #dc3545;">Rs: ' . number_format($calculatedCharge) . ' PKR</td>';
            echo '</tr>';
            $rowIndex++;
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '<p class="help-block"><em>Preview based on Rs: 1,749 PKR cart total</em></p>';
        echo '</div>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

function paymentgatewaycharges_output($vars) {
    try {
        $charges = Capsule::table('mod_paymentgateway_charges')->get();
        
        echo '<h2>Payment Gateway Charges</h2>';
        echo '<p>Manage payment gateway charges displayed to customers. You can use percentage-based or fixed amount charges.</p>';
        
        if (isset($_POST['action']) && $_POST['action'] == 'save') {
            if (isset($_POST['charges'])) {
                foreach ($_POST['charges'] as $id => $data) {
                    Capsule::table('mod_paymentgateway_charges')
                        ->where('id', $id)
                        ->update([
                            'display_name' => $data['display_name'],
                            'provision_percentage' => $data['provision_percentage'],
                            'fixed_amount' => !empty($data['fixed_amount']) ? $data['fixed_amount'] : null,
                            'charge_type' => $data['charge_type'],
                            'active' => isset($data['active']) ? 1 : 0
                        ]);
                }
                echo '<div class="alert alert-success">Settings saved!</div>';
                $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh data
            }
        }
        
        if (isset($_POST['action']) && $_POST['action'] == 'add') {
            Capsule::table('mod_paymentgateway_charges')->insert([
                'gateway_name' => $_POST['gateway_name'],
                'display_name' => $_POST['display_name'],
                'provision_percentage' => $_POST['provision_percentage'],
                'fixed_amount' => !empty($_POST['fixed_amount']) ? $_POST['fixed_amount'] : null,
                'charge_type' => $_POST['charge_type'],
                'active' => isset($_POST['active']) ? 1 : 0
            ]);
            echo '<div class="alert alert-success">New gateway added!</div>';
            $charges = Capsule::table('mod_paymentgateway_charges')->get(); // Refresh data
        }
        
        // Calculator section
        $sampleAmount = isset($_POST['sample_amount']) ? $_POST['sample_amount'] : 9000;
        echo '<div class="panel panel-info">';
        echo '<div class="panel-heading"><strong>💰 Calculate Charges For Amount</strong></div>';
        echo '<div class="panel-body">';
        echo '<form method="post" style="display: inline;">';
        echo '<div class="form-inline">';
        echo '<label>Test Amount: </label> ';
        echo '<input type="number" name="sample_amount" value="' . $sampleAmount . '" class="form-control" style="width: 120px; display: inline-block;"> ';
        echo '<span>PKR</span> ';
        echo '<button type="submit" class="btn btn-info">Calculate</button>';
        echo '</div>';
        echo '</form>';
        echo '</div></div>';
        
        echo '<form method="post">';
        echo '<input type="hidden" name="action" value="save">';
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Gateway</th>';
        echo '<th>Display Name</th>';
        echo '<th>Charge Type</th>';
        echo '<th>Provision %</th>';
        echo '<th>Fixed Amount (PKR)</th>';
        echo '<th style="background: #fff3cd;">💵 Calculated (Rs ' . number_format($sampleAmount) . ')</th>';
        echo '<th>Active</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($charges as $charge) {
            $chargeType = isset($charge->charge_type) ? $charge->charge_type : 'percentage';
            $fixedAmount = isset($charge->fixed_amount) ? $charge->fixed_amount : '';
            
            if ($chargeType == 'fixed' && $fixedAmount > 0) {
                $calculatedAmount = $fixedAmount;
                $displayText = 'Rs: ' . number_format($calculatedAmount) . ' PKR (Fixed)';
            } else {
                $calculatedAmount = round(($sampleAmount * $charge->provision_percentage) / 100);
                $displayText = 'Rs: ' . number_format($calculatedAmount) . ' PKR (' . $charge->provision_percentage . '%)';
            }
            
            echo '<tr>';
            echo '<td><code>' . htmlspecialchars($charge->gateway_name) . '</code></td>';
            echo '<td><input type="text" name="charges[' . $charge->id . '][display_name]" value="' . htmlspecialchars($charge->display_name) . '" class="form-control"></td>';
            
            echo '<td>';
            echo '<select name="charges[' . $charge->id . '][charge_type]" class="form-control" style="width: 110px;">';
            echo '<option value="percentage"' . ($chargeType == 'percentage' ? ' selected' : '') . '>Percentage</option>';
            echo '<option value="fixed"' . ($chargeType == 'fixed' ? ' selected' : '') . '>Fixed</option>';
            echo '</select>';
            echo '</td>';
            
            echo '<td><input type="number" step="0.1" name="charges[' . $charge->id . '][provision_percentage]" value="' . $charge->provision_percentage . '" class="form-control" style="width:80px"></td>';
            echo '<td><input type="number" step="0.01" name="charges[' . $charge->id . '][fixed_amount]" value="' . $fixedAmount . '" class="form-control" style="width:100px" placeholder="Optional"></td>';
            
            echo '<td style="text-align: center; font-weight: bold; color: #dc3545; background: #fff3cd;">' . $displayText . '</td>';
            
            echo '<td style="text-align: center;"><input type="checkbox" name="charges[' . $charge->id . '][active]" value="1"' . ($charge->active ? ' checked' : '') . '></td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '<button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>';
        echo '</form>';
        
        // Add new gateway section
        echo '<hr>';
        echo '<div class="panel panel-success">';
        echo '<div class="panel-heading"><strong>➕ Add New Gateway</strong></div>';
        echo '<div class="panel-body">';
        echo '<form method="post" class="form-horizontal">';
        echo '<input type="hidden" name="action" value="add">';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Gateway Name:</label>';
        echo '<div class="col-sm-3"><input type="text" name="gateway_name" class="form-control" placeholder="paypal" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Display Name:</label>';
        echo '<div class="col-sm-5"><input type="text" name="display_name" class="form-control" placeholder="PayPal Online Payment" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Charge Type:</label>';
        echo '<div class="col-sm-2">';
        echo '<select name="charge_type" class="form-control">';
        echo '<option value="percentage">Percentage</option>';
        echo '<option value="fixed">Fixed Amount</option>';
        echo '</select>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Provision %:</label>';
        echo '<div class="col-sm-2"><input type="number" step="0.1" name="provision_percentage" class="form-control" placeholder="2.5" required></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<label class="col-sm-2 control-label">Fixed Amount:</label>';
        echo '<div class="col-sm-2"><input type="number" step="0.01" name="fixed_amount" class="form-control" placeholder="50.00"></div>';
        echo '<div class="col-sm-3"><span class="help-block">PKR (Optional, only for fixed type)</span></div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<div class="col-sm-offset-2 col-sm-10">';
        echo '<label><input type="checkbox" name="active" value="1" checked> Active</label>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="form-group">';
        echo '<div class="col-sm-offset-2 col-sm-10">';
        echo '<button type="submit" class="btn btn-success">➕ Add Gateway</button>';
        echo '</div>';
        echo '</div>';
        
        echo '</form>';
        echo '</div>';
        echo '</div>';
        
        // Enhanced preview
        echo '<div class="panel panel-warning">';
        echo '<div class="panel-heading"><strong>👁️ Client View Preview</strong></div>';
        echo '<div class="panel-body">';
        echo '<p>This is how customers will see the charges table during checkout:</p>';
        
        echo '<div style="border: 2px solid #dc3545; border-radius: 5px; padding: 15px; background: #fff; max-width: 700px;">';
        echo '<h4 style="text-align: center; margin-bottom: 20px; color: #333; font-weight: 600;">Payment Gateway Charges</h4>';
        echo '<table style="width: 100%; border-collapse: collapse;">';
        echo '<thead>';
        echo '<tr>';
        echo '<th style="background: #f8f9fa; padding: 12px; border-bottom: 1px solid #dee2e6; font-weight: 600;">Name</th>';
        echo '<th style="background: #f8f9fa; padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 600;">Provision</th>';
        echo '<th style="background: #f8f9fa; padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6; font-weight: 600;">Calculated</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        $previewTotal = 1749;
        $rowIndex = 0;
        foreach ($charges->where('active', 1) as $charge) {
            $chargeType = isset($charge->charge_type) ? $charge->charge_type : 'percentage';
            $fixedAmount = isset($charge->fixed_amount) ? $charge->fixed_amount : 0;
            
            if ($chargeType == 'fixed' && $fixedAmount > 0) {
                $calculatedCharge = $fixedAmount;
                $provisionText = 'Fixed';
            } else {
                $calculatedCharge = round(($previewTotal * $charge->provision_percentage) / 100);
                $provisionText = '+ ' . number_format($charge->provision_percentage, 1) . '%';
            }
            
            $backgroundColor = ($rowIndex % 2 == 0) ? '#ffffff' : '#f8f9fa';
            
            echo '<tr style="background-color: ' . $backgroundColor . ';">';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6;">' . htmlspecialchars($charge->display_name) . '</td>';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #28a745;">' . $provisionText . '</td>';
            echo '<td style="padding: 12px; border-bottom: 1px solid #dee2e6; text-align: center; font-weight: 600; color: #dc3545;">Rs: ' . number_format($calculatedCharge) . ' PKR</td>';
            echo '</tr>';
            $rowIndex++;
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '<p class="help-block"><em>Preview based on Rs: 1,749 PKR cart total</em></p>';
        echo '</div>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}
