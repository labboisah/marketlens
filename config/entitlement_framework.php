<?php

return [
    'schema_version' => 1,
    'product_code' => env('KERNELBRIDGE_PRODUCT_CODE', 'MARKETLENS'),
    'catalog_revision' => (int) env('MARKETLENS_ENTITLEMENT_CATALOG_REVISION', 3),
    'module_groups' => [
        'retail-operations' => ['sales-cash', 'inventory-supply'],
        'mode-capabilities' => ['production', 'services', 'shareholders'],
        'monitoring-reporting' => ['monitoring-reporting', 'support-integrations'],
        'deployment-and-branding' => ['deployment-mode', 'branding'],
    ],
    'modules' => [
        'sales-cash' => [
            'description' => 'Sell products, collect payments, and operate cashier workflows.',
            'features' => [
                'sales' => 'Record sales and sales payments through the licensed MarketLens system.',
                'cashier_shifts' => 'Open, close, settle, and review cashier shifts.',
                'customer_debts' => 'Track customer debts through ledger transactions.',
            ],
        ],
        'inventory-supply' => [
            'description' => 'Manage catalog, inventory, purchases, suppliers, and expenses.',
            'features' => [
                'inventory' => 'Track stock through auditable inventory movements.',
                'purchases' => 'Record purchases and supplier account activity.',
                'expenses' => 'Record and report business expenses.',
            ],
        ],
        'production' => [
            'description' => 'Operate production batches and supported profit-sharing workflows.',
            'features' => [
                'production' => 'Use production batches, cost layers, and production reporting.',
                'production_machines' => 'Register and use production machines and machine utilization.',
                'production_staff' => 'Assign staff to production and record staff participation.',
                'production_materials' => 'Manage production materials, recipes, and material consumption.',
                'production_goods' => 'Produce finished goods and track completed batch output.',
                'production_sharing' => 'Calculate production staff and machine commission allocations.',
                'production_settlements' => 'Review and settle production staff and machine earnings.',
            ],
        ],
        'services' => [
            'description' => 'Operate service orders and service revenue-sharing workflows.',
            'features' => [
                'services' => 'Use service-order, service-payment, and service-earnings workflows.',
                'service_catalog' => 'Create and price the business service catalog.',
                'service_staff' => 'Assign staff to service work and track participation.',
                'service_commissions' => 'Configure commission rules and calculate service commission allocations.',
                'staff_earnings' => 'Maintain the append-only staff earnings ledger.',
                'staff_settlements' => 'Review, pay, and reconcile staff earnings settlements.',
                'service_inventory' => 'Record inventory consumption and returns for service work.',
            ],
        ],
        'shareholders' => [
            'description' => 'Manage ownership records and profit distribution independently of operating modes.',
            'features' => [
                'shareholders' => 'Manage shareholder records and profit distribution.',
            ],
        ],
        'monitoring-reporting' => [
            'description' => 'Provide synchronized owner monitoring and reporting.',
            'features' => [
                'monitoring' => 'View authorized synchronized business monitoring data.',
                'reports' => 'Generate and review licensed MarketLens reports.',
            ],
        ],
        'support-integrations' => [
            'description' => 'Support configured product assistance and integration capabilities.',
            'features' => [
                'api_integration' => 'Use supported approved MarketLens API integrations.',
                'priority_support' => 'Receive priority support under the subscription.',
            ],
        ],
        'deployment-mode' => [
            'description' => 'Choose the licensed deployment topology for the business account.',
            'features' => [
                'deployment_single_standalone' => 'Run one standalone Business Server and client installation on a single computer.',
                'deployment_multi_standalone' => 'Run multiple independent standalone installations with separate operational data.',
                'deployment_network' => 'Run Business Server installations for branches with multiple Business App clients connected over the local network.',
            ],
        ],
        'branding' => [
            'description' => 'Customize the MarketLens installation with the business brand.',
            'features' => [
                'branding_customization' => 'Customize the installed application branding, including logo, colors, and themes.',
            ],
        ],
    ],
    'module_capabilities' => [
        'sales-cash' => 'marketlens.module.sales-cash',
        'inventory-supply' => 'marketlens.module.inventory-supply',
        'production' => 'marketlens.module.production',
        'services' => 'marketlens.module.services',
        'shareholders' => 'marketlens.module.shareholders',
        'monitoring-reporting' => 'marketlens.module.monitoring-reporting',
        'support-integrations' => 'marketlens.module.support-integrations',
        'deployment-mode' => 'marketlens.module.deployment-mode',
        'branding' => 'marketlens.module.branding',
    ],
    'feature_capabilities' => [
        'sales' => 'marketlens.feature.sales-cash.sales',
        'cashier_shifts' => 'marketlens.feature.sales-cash.cashier-shifts',
        'customer_debts' => 'marketlens.feature.sales-cash.customer-debts',
        'inventory' => 'marketlens.feature.inventory-supply.inventory',
        'purchases' => 'marketlens.feature.inventory-supply.purchases',
        'expenses' => 'marketlens.feature.inventory-supply.expenses',
        'production' => 'marketlens.feature.production.production',
        'production_machines' => 'marketlens.feature.production.machines',
        'production_staff' => 'marketlens.feature.production.staff-participation',
        'production_materials' => 'marketlens.feature.production.materials-and-recipes',
        'production_goods' => 'marketlens.feature.production.finished-goods',
        'production_sharing' => 'marketlens.feature.production.commission-allocation',
        'production_settlements' => 'marketlens.feature.production.earnings-settlement',
        'services' => 'marketlens.feature.services.services',
        'service_catalog' => 'marketlens.feature.services.service-catalog',
        'service_staff' => 'marketlens.feature.services.staff-assignment',
        'service_commissions' => 'marketlens.feature.services.commission-rules',
        'staff_earnings' => 'marketlens.feature.services.staff-earnings-ledger',
        'staff_settlements' => 'marketlens.feature.services.staff-earnings-settlement',
        'service_inventory' => 'marketlens.feature.services.inventory-usage',
        'shareholders' => 'marketlens.feature.shareholders.shareholders',
        'monitoring' => 'marketlens.feature.monitoring-reporting.monitoring',
        'reports' => 'marketlens.feature.monitoring-reporting.reports',
        'api_integration' => 'marketlens.feature.support-integrations.api-integration',
        'priority_support' => 'marketlens.feature.support-integrations.priority-support',
        'deployment_single_standalone' => 'marketlens.deployment-mode.single-standalone',
        'deployment_multi_standalone' => 'marketlens.deployment-mode.multi-standalone',
        'deployment_network' => 'marketlens.deployment-mode.network',
        'branding_customization' => 'marketlens.branding.customization',
    ],
    'deployment_modes' => [
        'single_standalone' => [
            'label' => 'Single standalone',
            'description' => 'One standalone Business Server and client installation on a single computer.',
            'grant' => 'marketlens.deployment-mode.single-standalone',
        ],
        'multi_standalone' => [
            'label' => 'Multi-standalone',
            'description' => 'Multiple independent standalone installations with separate operational data.',
            'grant' => 'marketlens.deployment-mode.multi-standalone',
        ],
        'network' => [
            'label' => 'Network',
            'description' => 'Branch Business Servers serve multiple Business App clients over the local network.',
            'grant' => 'marketlens.deployment-mode.network',
        ],
    ],
    'limit_capabilities' => [
        'marketlens.limit.max_branches' => [
            'unit' => 'branches',
            'scope' => 'business',
            'description' => 'Maximum active branches allowed for one MarketLens subscription.',
        ],
        'marketlens.limit.max_server_installations' => [
            'unit' => 'server_installations',
            'scope' => 'subscription',
            'description' => 'Maximum active MarketLens Business Server installations allowed for one subscription.',
        ],
        'marketlens.limit.max_client_app_devices' => [
            'unit' => 'client_app_devices',
            'scope' => 'subscription',
            'description' => 'Maximum active and pending MarketLens Business App devices allowed for one subscription.',
        ],
        'marketlens.limit.max_operational_users' => [
            'unit' => 'operational_users',
            'scope' => 'business',
            'description' => 'Maximum operational users allowed for one MarketLens business.',
        ],
        'marketlens.limit.max_sales_transactions' => [
            'unit' => 'sales_transactions',
            'scope' => 'business',
            'description' => 'Maximum sales transactions allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_production_batches' => [
            'unit' => 'production_batches',
            'scope' => 'business',
            'description' => 'Maximum production batches allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_service_orders' => [
            'unit' => 'service_orders',
            'scope' => 'business',
            'description' => 'Maximum service orders allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_service_commissions' => [
            'unit' => 'service_commission_allocations',
            'scope' => 'business',
            'description' => 'Maximum service commission allocations allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_staff_earning_transactions' => [
            'unit' => 'staff_earning_transactions',
            'scope' => 'business',
            'description' => 'Maximum staff earning ledger transactions allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_staff_settlements' => [
            'unit' => 'staff_settlements',
            'scope' => 'business',
            'description' => 'Maximum staff earning settlements allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_purchases' => [
            'unit' => 'purchases',
            'scope' => 'business',
            'description' => 'Maximum purchases allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_expenses' => [
            'unit' => 'expenses',
            'scope' => 'business',
            'description' => 'Maximum expense records allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
        'marketlens.limit.max_report_exports' => [
            'unit' => 'report_exports',
            'scope' => 'business',
            'description' => 'Maximum report exports allowed each calendar month.',
            'period' => [
                'unit' => 'month',
                'reset' => 'calendar',
                'time_zone' => config('app.timezone', 'Africa/Lagos'),
            ],
        ],
    ],
];
