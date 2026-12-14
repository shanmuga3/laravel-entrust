<?php echo '<?php' ?>


namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class LaravelEntrustSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Safe to run more than once: roles, permissions and users that already
     * exist are reused. Nothing is deleted unless entrust_seeder.truncate_tables
     * is true, and the users table is never emptied.
     */
    public function run(): void
    {
        if (config('entrust_seeder.truncate_tables')) {
            $this->command->info('Truncating the roles and permissions tables');
            $this->truncateEntrustTables();
        }

        $config = config('entrust_seeder.role_structure', []);
        $userRoles = config('entrust_seeder.user_roles', []);
        $mapPermission = collect(config('entrust_seeder.permissions_map'));

        foreach ($config as $key => $modules) {
            $role = \{{ $role }}::firstOrCreate(['name' => $key], [
                'display_name' => ucwords(str_replace('_', ' ', $key)),
                'description' => ucwords(str_replace('_', ' ', $key)),
            ]);
            $permissions = [];

            $this->command->info('Creating Role '.strtoupper($key));

            foreach ($modules as $module => $value) {
                foreach (explode(',', $value) as $perm) {
                    $permissionValue = $mapPermission->get($perm);

                    $permissions[] = \{{ $permission }}::firstOrCreate(['name' => $permissionValue.'-'.$module], [
                        'display_name' => ucfirst($permissionValue).' '.ucwords(str_replace('_', ' ', $module)),
                        'description' => ucfirst($permissionValue).' '.ucwords(str_replace('_', ' ', $module)),
                    ])->id;

                    $this->command->info('Creating Permission to '.$permissionValue.' for '.$module);
                }
            }

            // Give the role exactly the permissions of the role structure.
            $role->syncPermissions($permissions);

            foreach ($userRoles[$key] ?? [] as $attributes) {
                $this->command->info("Creating '{$key}' user {$attributes['email']}");

                if (isset($attributes['password'])) {
                    $attributes['password'] = Hash::make($attributes['password']);
                }

                $user = \{{ $user }}::firstOrCreate(['email' => $attributes['email']], $attributes);

                $user->roles()->syncWithoutDetaching([$role->getKey()]);
                $user->flushCache();
            }
        }
    }

    /**
     * Truncate the roles, permissions and pivot tables. The users table is kept.
     */
    public function truncateEntrustTables(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('{{ config('entrust.tables.permission_role') }}')->truncate();
        DB::table('{{ config('entrust.tables.role_user') }}')->truncate();
        \{{ $role }}::truncate();
        \{{ $permission }}::truncate();

        Schema::enableForeignKeyConstraints();
    }
}
