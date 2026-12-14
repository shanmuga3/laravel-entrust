<?php

return [
    'role_structure' => [
        'admin' => [
            'users' => 'c,r,u,d',
            'admin' => 'c,r,u,d',
            'profile' => 'r,d',
        ],
        'subadmin' => [
            'users' => 'c,r,u',
            'profile' => 'r,u',
        ],
    ],

    /*
     * Users to create for each role. A user that already exists, found by
     * email, is given the role and otherwise left unchanged. Never ship real
     * passwords here: read them from the environment.
     */
    'user_roles' => [
        // 'admin' => [
        //     ['name' => 'Admin', 'email' => 'admin@example.com', 'password' => env('ENTRUST_ADMIN_PASSWORD')],
        // ],
    ],

    'permissions_map' => [
        'c' => 'create',
        'r' => 'read',
        'u' => 'update',
        'd' => 'delete',
    ],

    /*
     * Empty the roles, permissions, role_user and permission_role tables before
     * seeding. The users table is never emptied.
     */
    'truncate_tables' => false,
];
