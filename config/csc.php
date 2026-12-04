<?php
return [
    'permissions' => [
        'customers' => 'Customers', 'services' => 'Services & Categories',
        'transactions' => 'Transactions & Billing', 'finance' => 'Accounts, Expenses & Finance',
        'reports' => 'Reports', 'providers' => 'Providers & Wallets',
        'inventory' => 'Inventory & Purchases', 'employees' => 'Employees & Attendance',
        'closing' => 'Daily Closing', 'settings' => 'Settings, Backup & Logs',
    ],
    'roles' => [
        'admin' => ['*'],
        'manager' => ['customers','services','transactions','finance','reports','providers','inventory','employees','closing'],
        'accountant' => ['customers','finance','reports','closing','providers'],
        'operator' => ['customers','transactions'],
    ],
];
