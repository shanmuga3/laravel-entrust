<?php

/**
 * This file is part of Laravel Entrust,
 * Handle Role-based Permissions for Laravel.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Migration Suffix
    |--------------------------------------------------------------------------
    |
    | The suffix of the migration file created by laravel-entrust:migration,
    | for example 2026_01_01_000000_laravel_entrust_setup_tables.php.
    | It is also used to detect a migration that already exists.
    |
    */
    'migrationSuffix' => 'laravel_entrust_setup_tables',

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust User Model
    |--------------------------------------------------------------------------
    |
    | This is the users Model used by the application to handle ACL.
    | If you want the Laravel Entrust User Model to be in a different namespace or
    | to have a different name, you can do it here.
    |
    */
    'user_model' => 'App\Models\User',

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust User Table
    |--------------------------------------------------------------------------
    |
    | This is the users table used by the application to save users to the database.
    | If you want the Laravel Entrust User Table to be in a different namespace or
    | to have a different name, you can do it here.
    |
    */
    'user_table' => 'users',

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust User Key Type
    |--------------------------------------------------------------------------
    |
    | The type of the users table's primary key, used by the generated migration
    | for the user column of the role_user table.
    | Available: bigint|uuid|ulid
    |
    */
    'user_key_type' => 'bigint',

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Models
    |--------------------------------------------------------------------------
    |
    | These are the models used by Laravel Entrust to define the roles and permissions.
    | If you want the Laravel Entrust models to be in a different namespace or
    | to have a different name, you can do it here.
    |
    */
    'models' => [
        'role' => 'App\Models\Role',
        'permission' => 'App\Models\Permission',
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Default Configurations
    |--------------------------------------------------------------------------
    |
    | These Configurations are used by Laravel Entrust to define the defaults
    | If you want the Laravel Entrust to be in a different guards you can do it here.
    |
    */
    'defaults' => [
        'guard' => 'web',
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Tables
    |--------------------------------------------------------------------------
    |
    | These are the tables used by Laravel Entrust to store all the authorization data.
    |
    */
    'tables' => [
        'roles' => 'roles',
        'permissions' => 'permissions',
        'role_user' => 'role_user',
        'permission_role' => 'permission_role',
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Foreign Keys
    |--------------------------------------------------------------------------
    |
    | These are the foreign keys used by Laravel Entrust in the pivot tables.
    |
    */
    'foreign_keys' => [
        'user' => 'user_id',
        'role' => 'role_id',
        'permission' => 'permission_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Cache
    |--------------------------------------------------------------------------
    |
    | A user's roles and a role's permissions are cached in the default cache
    | store. Any store works. Changes made through the package clear only the
    | affected entries. The expiration time is in seconds.
    |
    */
    'cache' => [
        'enabled' => env('ENTRUST_ENABLE_CACHE', true),
        'expiration_time' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Gate
    |--------------------------------------------------------------------------
    |
    | When enabled, Laravel's Gate grants any ability that matches one of the
    | user's permission names. $user->can('edit-post'), @can('edit-post'),
    | $this->authorize('edit-post') and the can: middleware then work with
    | Entrust permissions. Policies still decide for users without it.
    |
    */
    'gate' => [
        'register' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Entrust Middleware
    |--------------------------------------------------------------------------
    |
    | This configuration helps to customize the Laravel Entrust middleware behavior.
    |
    */
    'middleware' => [
        /**
         * Register the role, permission and ability middleware aliases automatically
         */
        'register' => true,

        /**
         * Method to be called in the middleware return case.
         * Available: abort|redirect
         */
        'handling' => 'abort',

        /**
         * Handlers for the unauthorized method in the middlewares.
         * The name of the handler must be the same as the handling.
         */
        'handlers' => [
            /**
             * Aborts the execution with a 403 code and allows you to provide the response text
             */
            'abort' => [
                'code' => 403,
                'message' => 'You don\'t Have a permission to Access this page.',
            ],

            /**
             * Redirects the user to the given url.
             * If you want to flash a key to the session,
             * you can do it by setting the key and the content of the message
             * If the message content is empty it won't be added to the redirection.
             */
            'redirect' => [
                'url' => '/',
                'message' => [
                    'key' => 'error',
                    'content' => 'You don\'t Have a permission to Access this page',
                ],
            ],
        ],
    ],
];
