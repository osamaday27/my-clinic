<?php

/*
| RBAC permissions matrix: ability => roles allowed.
| super_admin is implicitly granted everything through Gate::before().
| Registered as Gates in AppServiceProvider and rendered read-only on the Users & Roles screen.
*/
return [
    'groups' => [
        'clinical' => ['dashboard.view', 'appointments.view', 'appointments.manage', 'patients.view', 'patients.manage', 'emr.view', 'consultation.access', 'vitals.record', 'lab.view'],
        'operations' => ['catalog.view', 'catalog.manage', 'inventory.view'],
        'finance' => ['billing.view', 'billing.void', 'insurance.view', 'treasury.manage', 'reports.view'],
        'admin' => ['users.manage', 'audit.view', 'settings.manage'],
    ],

    'abilities' => [
        'dashboard.view' => ['manager', 'reception', 'doctor', 'nurse', 'pharmacist', 'accountant'],
        'appointments.view' => ['manager', 'reception', 'doctor', 'nurse', 'pharmacist', 'accountant'],
        'appointments.manage' => ['manager', 'reception'],
        'patients.view' => ['manager', 'reception', 'doctor', 'nurse'],
        'patients.manage' => ['manager', 'reception'],
        'emr.view' => ['manager', 'doctor', 'nurse'],
        'consultation.access' => ['manager', 'doctor'],
        'vitals.record' => ['manager', 'doctor', 'nurse'],
        'lab.view' => ['manager', 'doctor', 'nurse'],
        'catalog.view' => ['manager', 'reception'],
        'catalog.manage' => ['manager'],
        'inventory.view' => ['manager', 'pharmacist', 'nurse'],
        'billing.view' => ['manager', 'reception', 'accountant'],
        'billing.void' => ['manager', 'accountant'],
        'insurance.view' => ['manager', 'reception', 'accountant'],
        'treasury.manage' => ['manager', 'reception', 'accountant'],
        'reports.view' => ['manager', 'accountant'],
        'users.manage' => ['manager'],
        'audit.view' => ['manager'],
        'settings.manage' => ['manager'],
    ],
];
