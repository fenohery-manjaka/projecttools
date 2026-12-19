<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Initial roles, taken from the prototype. The super admin edits them afterwards
 * in Settings › Roles; existing roles keep their permissions, with task creation
 * enabled for every starting role.
 *
 * A new module adds its permissions to the lists below.
 */
class RoleSeeder extends Seeder
{
    /**
     * @var array<string, list<string>|'*'>
     */
    private const array ROLES = [
        'Administrateur' => '*',
        'Responsable' => [
            'members.view',
            'projects.view', 'projects.view-all', 'projects.create', 'projects.update', 'projects.manage-members',
            'projects.review-leave',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete', 'tasks.comment',
        ],
        'Contributeur' => [
            'members.view',
            'projects.view',
            'projects.review-leave',
            'tasks.view', 'tasks.create', 'tasks.update', 'tasks.comment',
        ],
        'Observateur' => [
            'members.view',
            'projects.view',
            'tasks.view', 'tasks.create', 'tasks.comment',
        ],
    ];

    public function run(): void
    {
        Artisan::call('projecttools:sync-permissions');

        foreach (self::ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions === '*' ? Permission::all() : $permissions);
            }

            $role->givePermissionTo('tasks.create');
        }
    }
}
