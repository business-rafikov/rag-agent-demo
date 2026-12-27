<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateUser extends Command
{
    protected $signature = 'demo:user {name} {--password= : created automatically if left out} {--admin : may open the admin page}';

    protected $description = 'Creates a user, or gives an existing user a new password and ends their sessions';

    public function handle(): int
    {
        $password = $this->option('password') ?: Str::password(config('interface.password.created'), symbols: false);
        if (strlen($password) < config('interface.password.shortest')) {
            $this->error('The password needs at least ' . config('interface.password.shortest') . ' characters.');

            return self::FAILURE;
        }
        $user = User::firstOrNew(['name' => $this->argument('name')], ['is_admin' => false]);
        $user->password = $password;
        // A new password alone does not take the rights of an administrator away.
        $user->is_admin = $user->is_admin || $this->option('admin');
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->info("User \"{$user->name}\"" . ($user->is_admin ? ' (administrator)' : '') . ' can log in.');
        $this->option('password') || $this->line("Password: $password");

        return self::SUCCESS;
    }
}
