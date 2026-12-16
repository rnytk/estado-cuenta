<?php

return [
    'initial_admin_email' => env('INITIAL_ADMIN_EMAIL'),
    'initial_admin_name' => env('INITIAL_ADMIN_NAME', 'Administrador Principal'),

    'permissions' => [
        [
            'name' => 'associates.search',
            'module' => 'Asociados',
            'label' => 'Buscar asociados',
            'description' => 'Permite consultar asociados por código, DPI o nombre.',
        ],
        [
            'name' => 'credits.view',
            'module' => 'Créditos',
            'label' => 'Ver créditos',
            'description' => 'Permite visualizar la pestaña de créditos y sus estados de cuenta.',
        ],
        [
            'name' => 'credits.download_pdf',
            'module' => 'Créditos',
            'label' => 'Descargar PDF de créditos',
            'description' => 'Permite descargar estados de cuenta de créditos en formato PDF.',
        ],
        [
            'name' => 'savings.view',
            'module' => 'Ahorros',
            'label' => 'Ver ahorros',
            'description' => 'Permite visualizar la pestaña de ahorros, cuentas y movimientos.',
        ],
        [
            'name' => 'savings.download_pdf',
            'module' => 'Ahorros',
            'label' => 'Descargar PDF de ahorros',
            'description' => 'Permite descargar estados de cuenta de ahorros en formato PDF.',
        ],
        [
            'name' => 'savings.reprint_receipt',
            'module' => 'Comprobantes',
            'label' => 'Reimprimir comprobantes',
            'description' => 'Permite reimprimir comprobantes digitales de transacciones en Vimacoop.',
        ],
        [
            'name' => 'users.manage',
            'module' => 'Administración',
            'label' => 'Gestionar usuarios',
            'description' => 'Permite pre-autorizar, activar/desactivar y asignar permisos a usuarios.',
        ],
        [
            'name' => 'roles.manage',
            'module' => 'Administración',
            'label' => 'Gestionar roles',
            'description' => 'Permite crear y modificar roles y sus permisos base.',
        ],
        [
            'name' => 'audit.view',
            'module' => 'Administración',
            'label' => 'Ver bitácora',
            'description' => 'Permite consultar el historial de accesos, consultas, descargas y reimpresiones.',
        ],
    ],

    'default_roles' => [
        'administrador' => [
            'associates.search',
            'credits.view',
            'credits.download_pdf',
            'savings.view',
            'savings.download_pdf',
            'savings.reprint_receipt',
            'users.manage',
            'roles.manage',
            'audit.view',
        ],
        'receptoria' => [
            'associates.search',
            'credits.view',
            'credits.download_pdf',
            'savings.view',
            'savings.download_pdf',
            'savings.reprint_receipt',
        ],
        'creditos' => [
            'associates.search',
            'credits.view',
            'credits.download_pdf',
        ],
        'ahorros' => [
            'associates.search',
            'savings.view',
            'savings.download_pdf',
            'savings.reprint_receipt',
        ],
        'solo-consulta' => [
            'associates.search',
            'credits.view',
            'savings.view',
        ],
    ],
];
