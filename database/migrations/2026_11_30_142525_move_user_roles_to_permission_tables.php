<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MODEL_TYPE = 'App\\Models\\User';

    /**
     * Replace the single users.role column with the role/permission tables, so a
     * user can hold several roles and roles can be edited without code changes.
     * Existing assignments are carried over. Permissions are attached by
     * `php artisan marvel:sync-permissions` (run after migrating).
     */
    public function up(): void
    {
        $now = now();

        foreach (DB::table('users')->select('id', 'role')->whereNotNull('role')->get() as $user) {
            $roleId = DB::table('roles')->where('name', $user->role)->where('guard_name', 'web')->value('id')
                ?? DB::table('roles')->insertGetId(['name' => $user->role, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);

            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleId,
                'model_type' => self::MODEL_TYPE,
                'model_id' => $user->id,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropColumn('role');
            $table->index('is_active');
        });
    }

    /**
     * Restores the column with each user's first role.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->string('role', 30)->default('editor')->after('password');
            $table->index(['role', 'is_active']);
        });

        $assignments = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_type', self::MODEL_TYPE)
            ->orderBy('roles.id')
            ->get(['model_id', 'roles.name']);

        foreach ($assignments->unique('model_id') as $assignment) {
            DB::table('users')->where('id', $assignment->model_id)->update(['role' => $assignment->name]);
        }
    }
};
