<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {email : Login email}
                            {--name=Admin : Display name, used only for a new account}';

    protected $description = 'Create an admin login, or reset the password of an existing one';

    public function handle()
    {
        $email = $this->argument('email');

        // Taken from the environment rather than an option so it never shows up in `ps`.
        $password = getenv('ADMIN_PASSWORD') ?: null;
        if ($password === null && $this->input->isInteractive()) {
            $password = $this->secret('Password (leave empty to generate one)');
        }

        $generated = empty($password);
        if ($generated) {
            $password = Str::random(20);
        }

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email|max:255', 'password' => 'required|string|min:8']
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return 1;
        }

        $user = User::firstOrNew(['email' => $email]);
        $isNew = !$user->exists;
        if ($isNew) {
            $user->name = $this->option('name');
        }
        $user->password = Hash::make($password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->info($isNew ? "Admin created: {$email}" : "Password updated: {$email}");
        if ($generated) {
            $this->line("Password: {$password}");
        }

        return 0;
    }
}
