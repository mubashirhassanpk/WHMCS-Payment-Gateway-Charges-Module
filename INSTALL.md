# WHMCS Payment Gateway Charges - Installation Guide

## 📦 **What You Have:**
- `paymentgatewaycharges.php` - Main module file
- `client_hook.php` - Client area display hook
- This installation guide

## 🚀 **Installation Steps:**

### Step 1: Upload Main Module
1. **Upload `paymentgatewaycharges.php`** to your WHMCS server at:
   ```
   /modules/addons/paymentgatewaycharges/paymentgatewaycharges.php
   ```
   
   Create the `paymentgatewaycharges` folder if it doesn't exist.

### Step 2: Activate Module
1. Login to WHMCS Admin Area
2. Go to **Setup** → **Addon Modules**
3. Find "Payment Gateway Charges" in the list
4. Click **Activate**
5. Set configuration:
   - **Enable Module**: Yes
   - **Currency**: PKR

### Step 3: Test Admin Interface
1. Click **Configure** next to the module
2. You should see the management interface with 4 default gateways
3. You can edit provision percentages and add new gateways
4. Check the preview at the bottom - it should show the charges table

### Step 4: Add Client Display (Optional)
If you want the charges to show on checkout pages:

1. **Upload `client_hook.php`** to:
   ```
   /includes/hooks/paymentgatewaycharges.php
   ```
2. Visit your cart/checkout page
3. You should see the Payment Gateway Charges table

## ✅ **Default Gateways Included:**
- EasyPaisa, JazzCash, Google Pay Or Pak Cards (1.5%)
- Bank Transfer (Offline) (1.5%)
- Credit Card Or Debit Card (2.9%)
- Bitcoin Online (3.5%)

## 🛠 **Troubleshooting:**

### If you get errors:
1. Check PHP error logs
2. Make sure file permissions are correct (644 for files, 755 for directories)
3. Verify WHMCS version compatibility (works with WHMCS 7.x and 8.x)

### If charges don't display:
1. Make sure module is activated and enabled
2. Check that the hook file is in the correct location
3. Clear any template cache

## 📋 **File Structure:**
```
/modules/addons/paymentgatewaycharges/
└── paymentgatewaycharges.php

/includes/hooks/
└── paymentgatewaycharges.php (copy of client_hook.php)
```

That's it! Your payment gateway charges should now display exactly like in your screenshot.

## 🎯 **Expected Result:**
During checkout, customers will see a red-bordered table showing:
- Gateway names
- Provision percentages  
- Calculated charges based on cart total
- Exactly matching your screenshot design

## 📞 **Support:**
If you need help or customization, the module code is well-documented and easy to modify.
