<?php

return [
    'name' => 'BD Courier Manager',
    'create' => 'New Courier Parcel',

    'menu' => [
        'license' => 'License & Updates',
    ],

    'license' => [
        'activation_panel_title' => 'License Activation',
        'license_code' => 'License code',
        'license_code_placeholder' => 'Paste the license code you received on purchase',
        'license_code_required' => 'Please enter a license code.',
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'reverify' => 'Re-verify now',
        'deactivate_confirm' => 'Deactivating will free up this activation slot but courier automation will stop working here until re-activated. Continue?',
        'status' => 'Status',
        'status_active' => 'Active',
        'status_inactive' => 'Inactive',
        'status_invalid' => 'Invalid',
        'last_verified' => 'Last verified',
        'never_verified' => 'Never',
        'activated' => 'License activated successfully.',
        'activate_failed' => 'Could not activate this license. Please check the code and try again.',
        'deactivated' => 'License deactivated.',
        'deactivate_failed' => 'Could not reach the license server -- license was not deactivated. Try again.',
        'not_activated' => 'No license is activated yet.',
        'reverified_active' => 'License verified -- still active.',
        'reverified_inactive' => 'License verified -- no longer active.',

        'updates_panel_title' => 'Software Updates',
        'current_version' => 'Installed version',
        'latest_version' => 'Latest version',
        'released_at' => 'Released',
        'changelog' => 'Changelog',
        'up_to_date' => 'You are running the latest version.',
        'update_available' => 'A new update is available.',
        'download_update' => 'Download update',
        'download_requires_active_license' => 'Activate your license to download updates.',
        'update_check_failed' => 'Could not check for updates right now. Please try again later.',

        'update_now' => 'Update now',
        'update_now_confirm_title' => 'Update BD Courier Manager?',
        'update_now_confirm_body' => 'This will update live plugin files. A backup will be kept automatically. Continue?',
        'update_now_confirm_button' => 'Yes, update now',
        'update_now_cancel' => 'Cancel',
        'update_now_in_progress' => 'Updating...',
        'auto_update_unavailable_note' => "Auto-update isn't available on this server -- download and apply manually.",
    ],
    'delivery_statuses' => [
        'pending' => 'Pending',
        'in_review' => 'Pickup Requested',
        'hold' => 'Hold',
        'delivered_approval_pending' => 'Delivered Approval Pending',
        'partial_delivered_approval_pending' => 'Partial Delivered Approval Pending',
        'cancelled_approval_pending' => 'Cancelled Approval Pending',
        'unknown_approval_pending' => 'Unknown Approval Pending',
        'delivered' => 'Delivered',
        'partial_delivered' => 'Partial Delivered',
        'cancelled' => 'Cancelled',
        'unknown' => 'Unknown',
        'error' => 'Error',
    ],
    'details' => '
        <div style="font-family: Arial, sans-serif; color: #333; line-height: 1.5;">
            <h2 style="color: #0056b3;">Overview</h2>
            <p>This section allows you to configure the settings for the Steadfast API and manage various business information fields.</p>
            
            <h3 style="color: #444; margin-top: 20px;">Configuration Options:</h3>
            
            <ul style="margin-left: 20px;">
                
                <li>
                    <strong style="color: #333;">Enable SteadFast API:</strong> 
                    <span style="color: #555;">Toggle this option to enable or disable the Steadfast API integration.</span>
                </li>
                <li>
                    <strong style="color: #333;">Notes:</strong> 
                    <span style="color: #555;">Toggle this option to enable or disable the order note to send to Steadfast.</span>
                </li>
                <li>
                    <strong style="color: #333;">API Key & Secret Key:</strong> 
                    <span style="color: #555;">
                        These credentials can be obtained from <a href="https://steadfast.com.bd" target="_blank" style="color: #0056b3; text-decoration: none;">steadfast.com.bd</a>. 
                        Register as a merchant to access these keys.
                    </span>
                </li>
                <li>
                    <strong style="color: #333;">Use Business Info as Invoice Info:</strong> 
                    <span style="color: #555;">If enabled, the provided business information will appear on invoices. Otherwise, CMS information will be used.</span>
                </li>
                <li>
                    <strong style="color: #333;">Callback URL:</strong> 
                    <span style="color: #555;">Set this URL in your Steadfast dashboard under "More > API" to receive order status updates automatically.</span>
                </li>
                <li>
                    <strong style="color: #333;">Auth Token:</strong> 
                    <span style="color: #555;">
                        A Bearer <code>auth_token</code> is required for secure requests. Generate this by using a tool like <a href="https://jwt.io/" target="_blank" style="color: #0056b3; text-decoration: none;">JWT.io</a>. 
                        Copy the generated token and paste it here to authenticate and secure communication with the Steadfast API.
                    </span>
                </li>
                <li>
                    <strong style="color: #333;">Terms & Conditions:</strong> 
                    <span style="color: #555;">This text will appear on invoices, specifying your return policy and other conditions.</span>
                </li>
                <li>
                    <strong style="color: #333;">BD Courier API:</strong> 
                    <span style="color: #555;">Enable this to use the BD Courier API for fraud detection and order history tracking. Obtain an authentication token by logging in to <a href="https://bdcourier.com" target="_blank" style="color: #0056b3; text-decoration: none;">bdcourier.com</a>.</span>
                </li>
            </ul>
        </div>
    ',
];
