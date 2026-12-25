<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateUser extends Command
{
    protected $signature = 'demo:user {name} {--password= : created automatically if left out} {--admin : may open the admin page}';

    protected $description = 'Creates a user, or gives an existing user a new password';

    public function handle(): int
    {
        $password = $this->option('password') ?: implode('-', str_split(substr(strtolower(strtr(base64_encode(random_bytes(24)), '+/=01lo', 'abcdefg')), 0, 16), 4));
        if (strlen($password) < 8) {
            $this->error('The password needs at least 8 characters.');

            return self::FAILURE;
        }
        $user = User::updateOrCreate(['name' => $this->argument('name')], ['password' => $password, 'is_admin' => (bool) $this->option('admin')]);
        $this->info("User \"{$user->name}\"".($user->is_admin ? ' (administrator)' : '').' can log in.');
        $this->option('password') || $this->line("Password: $password");

        return self::SUCCESS;
    }
}
