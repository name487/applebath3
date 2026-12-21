<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('admin:create {email : The staff member\'s email address} {--name= : Their name}')]
#[Description('Create a staff account for the admin panel, or reset an existing account\'s password')]
class CreateAdminUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $existing = User::where('email', $email)->first();
        $name = $this->option('name') ?: ($existing?->name ?? $this->ask('Name'));
        $password = $this->secret('Password (at least 8 characters)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            ['email' => ['required', 'email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', Password::min(8)]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->info($existing ? "Password reset for {$email}." : "Staff account created for {$email}. Sign in at ".route('admin.login').'.');

        return self::SUCCESS;
    }
}
