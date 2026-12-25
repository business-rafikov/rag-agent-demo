<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateUser extends Command
{
    protected $signature = 'demo:user {name} {--password= : created automatically if left out} {--admin : may open the admin page}';

    protected $description = 'Creates a user, or gives an existing user a new password';

    public function handle(): int
    {
        $password = $this->option('password') ?: Str::password(config('demo.password.created'), symbols: false);
        if (strlen($password) < config('demo.password.shortest')) {
            $this->error('The password needs at least 8 characters.');

            return self::FAILURE;
        }
        $user = User::updateOrCreate(
            ['name' => $this->argument('name')],
            ['password' => $password, 'is_admin' => (bool) $this->option('admin')],
        );
        $this->info("User \"{$user->name}\"" . ($user->is_admin ? ' (administrator)' : '') . ' can log in.');
        $this->option('password') || $this->line("Password: $password");

        return self::SUCCESS;
    }
}
