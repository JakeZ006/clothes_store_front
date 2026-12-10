<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Set an account's role: customer, picker or admin, e.g. to set up the first admin.
 */
#[Signature('user:role {email : The account\'s email address} {role : customer, picker or admin}')]
#[Description('Set an account\'s role to customer, picker or admin')]
class SetUserRole extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = UserRole::tryFrom((string) $this->argument('role'));

        if ($role === null) {
            $this->error('The role must be one of: '.implode(', ', array_column(UserRole::cases(), 'value')).'.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error("No account has the email {$this->argument('email')}.");

            return self::FAILURE;
        }

        $user->role = $role;
        $user->save();

        $this->info("{$user->email} is now {$role->label()}.");

        return self::SUCCESS;
    }
}
