<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionDspAdmin extends Command
{
    protected $signature = 'dsp:provision-admin';

    protected $description = 'Interactively create the first DSP administrator account';

    public function handle(): int
    {
        $name = trim($this->ask('Administrator name'));
        $email = strtolower(trim($this->ask('Company email')));
        $roleName = $this->choice('Provisioned role', ['Admin', 'IT Admin'], 'Admin');
        $password = $this->secret('Password (minimum 12 characters)');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'string', 'min:12']],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        if (! hash_equals($password, (string) $confirmation)) {
            $this->error('Password confirmation did not match.');

            return self::FAILURE;
        }

        $role = Role::where('name', $roleName)->firstOrFail();
        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $role->id,
            'department' => 'Admin',
            'is_active' => true,
        ]);

        $this->info('Administrator account created. No password was displayed or stored in command output.');

        return self::SUCCESS;
    }
}
