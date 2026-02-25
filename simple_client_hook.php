<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

add_hook('ClientAreaFooterOutput', 1, function($vars) {
    if (!isset($vars['templatefile']) || $vars['templatefile'] != 'viewcart') {
        return '';
    }
    
    try {
        if (!Capsule::schema()->hasTable('mod_paymentgateway_charges')) {
            return '';
        }
        
        $charges = Capsule::table('mod_paymentgateway_charges')->where('active', 1)->get();
        
        if ($charges->count() == 0) {
            return '';
        }
        
        $total = 9000; // Default total
        
        $html = '<script>
$(document).ready(function() {
    var chargesHtml = \'<div style="border: 2px solid #dc3545; border-radius: 5px; margin: 20px 0; padding: 15px; background: #fff;">\';
    chargesHtml += \'<h4 style="text-align: center; margin-bottom: 20px;">Payment Gateway Charges</h4>\';
    chargesHtml += \'<table style="width: 100%; border-collapse: collapse;">\';
    chargesHtml += \'<tr><th style="background: #f8f9fa; padding: 10px;">Name</th><th style="background: #f8f9fa; padding: 10px; text-align: center;">Provision</th><th style="background: #f8f9fa; padding: 10px; text-align: center;">Calculated</th></tr>\';
    ';
    
    $i = 0;
    foreach ($charges as $charge) {
        $calc = round(($total * $charge->provision_percentage) / 100);
        $bg = ($i % 2 == 0) ? '#fff' : '#f8f9fa';
        
        $html .= 'chargesHtml += \'<tr style="background: ' . $bg . ';">\';';
        $html .= 'chargesHtml += \'<td style="padding: 10px;">' . addslashes($charge->display_name) . '</td>\';';
        $html .= 'chargesHtml += \'<td style="padding: 10px; text-align: center; color: green; font-weight: bold;">+ ' . $charge->provision_percentage . '%</td>\';';
        $html .= 'chargesHtml += \'<td style="padding: 10px; text-align: center; color: red; font-weight: bold;">Rs: ' . $calc . ' PKR</td>\';';
        $html .= 'chargesHtml += \'</tr>\';';
        $i++;
    }
    
    $html .= '
    chargesHtml += \'</table></div>\';
    
    // Try to find better insertion points in the checkout page
    if ($(".alert-success:contains(\'Total Due Today\')").length > 0) {
        $(".alert-success:contains(\'Total Due Today\')").after(chargesHtml);
    } else if ($(".alert-info").length > 0) {
        $(".alert-info").last().after(chargesHtml);
    } else if ($("h4:contains(\'Payment Details\')").length > 0) {
        $("h4:contains(\'Payment Details\')").before(chargesHtml);
    } else if ($(".alert").length > 0) {
        $(".alert").last().after(chargesHtml);
    } else if ($("input[type=submit]").length > 0) {
        $("input[type=submit]").first().parent().before(chargesHtml);
    } else {
        $("form").first().prepend(chargesHtml);
    }
});
</script>';
        
        return $html;
        
    } catch (Exception $e) {
        return '';
    }
});
