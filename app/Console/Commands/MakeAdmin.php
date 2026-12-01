<?php

namespace App\Console\Commands;

use App\Models\RgAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Create an in-site admin account, or reset one's password:
 *
 *   php artisan rg:admin you@example.com --name="Your Name"            # asks for the password
 *   php artisan rg:admin you@example.com --generate                    # prints a random password once
 *   php artisan rg:admin editor@example.com --role=editor
 *   php artisan rg:admin you@example.com --disable                     # turn an account off
 */
class MakeAdmin extends Command
{
    protected $signature = 'rg:admin {email} {--name=} {--role=admin : admin or editor} {--generate : generate a random password} {--disable}';

    protected $description = 'Create or update an admin account for the in-site admin (/admin)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->error('Not a valid email address.'); return self::FAILURE; }
        $admin = RgAdmin::where('email', $email)->first();

        if ($this->option('disable')) {
            if (!$admin) { $this->error('No admin with that email.'); return self::FAILURE; }
            $admin->update(['is_active' => false]);
            $this->info("Disabled {$email}.");
            return self::SUCCESS;
        }

        $role = in_array($this->option('role'), ['admin', 'editor'], true) ? $this->option('role') : 'admin';
        if ($this->option('generate')) {
            $password = Str::password(20);
        } else {
            $password = (string) $this->secret('Password (12 characters or more)');
            if (mb_strlen($password) < 12) { $this->error('Use at least 12 characters.'); return self::FAILURE; }
            if ($password !== (string) $this->secret('Repeat the password')) { $this->error('The passwords do not match.'); return self::FAILURE; }
        }

        $data = ['password' => $password, 'role' => $role, 'is_active' => true];
        if ($this->option('name') || !$admin) $data['name'] = (string) ($this->option('name') ?: Str::before($email, '@'));
        $admin ? $admin->update($data) : RgAdmin::create($data + ['email' => $email]);

        $this->info(($admin ? 'Updated' : 'Created') . " {$role} account {$email}. Sign in at " . url('/admin') . '.');
        if ($this->option('generate')) $this->line("Password (shown once): {$password}");
        return self::SUCCESS;
    }
}
