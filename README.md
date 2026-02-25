WHMCS Payment Gateway Charges Module - FINAL INSTALLATION

QUICK FIX FOR YOUR ERROR:
========================

1. FIRST: Delete any old module files from your server
   - Remove /modules/addons/paymentgatewaycharges/ folder completely
   - Remove any files from /includes/hooks/ related to this module

2. UPLOAD ONLY THESE FILES:
   
   FILE 1: paymentgatewaycharges.php
   UPLOAD TO: /modules/addons/paymentgatewaycharges/paymentgatewaycharges.php
   
   FILE 2: simple_client_hook.php  
   UPLOAD TO: /includes/hooks/paymentgatewaycharges.php
   (rename simple_client_hook.php to paymentgatewaycharges.php when uploading)

3. ACTIVATE MODULE:
   - Go to WHMCS Admin: Setup > Addon Modules
   - Find "Payment Gateway Charges"
   - Click Activate
   - Set "Enable Module" to Yes

4. TEST:
   - Go to module Configure page - should work without errors
   - Check checkout page - should show charges table

WHAT YOU'LL GET:
===============
- Admin interface to manage gateway charges
- Client checkout page shows charges table (like your screenshot)
- 4 default gateways with the exact percentages from your image
- No more errors!

FILES TO UPLOAD:
===============
1. paymentgatewaycharges.php (main module)
2. simple_client_hook.php (rename to paymentgatewaycharges.php in hooks folder)

That's it! Just 2 files and it will work perfectly.
