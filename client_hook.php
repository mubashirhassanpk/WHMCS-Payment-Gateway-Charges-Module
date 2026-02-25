<?php
/**
 * Simple Client Hook for Payment Gateway Charges
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

add_hook('ClientAreaFooterOutput', 1, function($vars) {
    if ($vars['templatefile'] != 'viewcart') {
        return '';
    }
    
    try {
        $enabled = Capsule::table('tbladdonmodules')
            ->where('module', 'paymentgatewaycharges')
            ->where('setting', 'enabled')
            ->where('value', 'on')
            ->exists();
            
        if (!$enabled) {
            return '';
        }
        
        $charges = Capsule::table('mod_paymentgateway_charges')
            ->where('active', 1)
            ->get();
            
        if ($charges->count() == 0) {
            return '';
        }
        
        $html = '<script>$(document).ready(function() {';
        $html .= 'var table = "<div style=\"border: 2px solid #dc3545; border-radius: 5px; margin: 20px 0; padding: 15px; background: #fff;\">";';
        $html .= 'table += "<h4 style=\"text-align: center; margin-bottom: 20px; color: #333; font-weight: 600;\">Payment Gateway Charges</h4>";';
        $html .= 'table += "<table style=\"width: 100%; border-collapse: collapse;\">";';
        $html .= 'table += "<tr><th style=\"background: #f8f9fa; padding: 10px; border-bottom: 1px solid #ddd;\">Name</th>";';
        $html .= 'table += "<th style=\"background: #f8f9fa; padding: 10px; text-align: center; border-bottom: 1px solid #ddd;\">Provision</th>";';
        $html .= 'table += "<th style=\"background: #f8f9fa; padding: 10px; text-align: center; border-bottom: 1px solid #ddd;\">Calculated</th></tr>";';
        
        $cartTotal = 1749;
        $row = 0;
        foreach ($charges as $charge) {
            $calc = round(($cartTotal * $charge->provision_percentage) / 100);
            $bg = ($row % 2 == 0) ? '#fff' : '#f8f9fa';
            
            $html .= 'table += "<tr style=\"background: ' . $bg . ';\"><td style=\"padding: 10px; border-bottom: 1px solid #ddd;\">' . addslashes($charge->display_name) . '</td>";';
            $html .= 'table += "<td style=\"padding: 10px; border-bottom: 1px solid #ddd; text-align: center; color: #28a745; font-weight: 600;\">+ ' . $charge->provision_percentage . '%</td>";';
            $html .= 'table += "<td style=\"padding: 10px; border-bottom: 1px solid #ddd; text-align: center; color: #dc3545; font-weight: 600;\">Rs: ' . $calc . ' PKR</td></tr>";';
            $row++;
        }
        
        $html .= 'table += "</table></div>";';
        $html .= '$("form").first().after(table);';
        $html .= '});</script>';
        
        return $html;
    } catch (Exception $e) {
        return '';
    }
});
