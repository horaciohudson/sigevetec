<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create the initial administrator from environment variables';

    public function handle(): int
    {
        $input = [
            'name' => config('admin.name'),
            'email' => config('admin.email'),
            'password' => config('admin.password'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->error('ADMIN_NAME, ADMIN_EMAIL and ADMIN_PASSWORD must be valid.');

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $input['email'])->first();

        if ($existingUser !== null) {
            if (! $existingUser->hasRole('admin')) {
                $this->error('A user with ADMIN_EMAIL already exists without the admin role.');

                return self::FAILURE;
            }

            $this->components->warn('An administrator with this email already exists. No changes were made.');

            return self::SUCCESS;
        }

        $adminRole = Role::query()->where('slug', 'admin')->first();

        if ($adminRole === null) {
            $this->error('The admin role does not exist. Run the role and permission seeder first.');

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $user->forceFill([
            'email_verified_at' => now(),
            'is_active' => true,
        ])->save();

        $user->assignRole($adminRole);

        AuditLog::record(
            'admin_created',
            null,
            $user,
            null,
            ['role' => $adminRole->slug, 'email_verified' => true],
            ['source' => 'app:create-admin'],
        );

        $this->info('Administrator created successfully.');

        return self::SUCCESS;
    }
}
