<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** First administrator for a real (non-demo) installation: the demo seeders only run in the local environment. */
class CreateAdmin extends Command
{
    protected $signature = 'nss:create-admin {email : Login e-mail} {--name=Administrator : Display name} {--password= : Omit to be asked (input hidden)}';

    protected $description = 'Create a platform administrator, or reset the password of an existing one.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = $this->option('password') ?: $this->secret('Password (min 8 characters, letters and numbers)');
        if (! $this->option('password') && $password !== $this->secret('Repeat the password')) {
            $this->error('The two passwords do not match.');

            return self::FAILURE;
        }

        $v = Validator::make(
            ['email' => $email, 'password' => $password, 'name' => $this->option('name')],
            ['email' => ['required', 'email:rfc', 'max:190'], 'password' => ['required', Password::min(8)->letters()->numbers()], 'name' => ['required', 'string', 'max:120']]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $m) {
                $this->error($m);
            }

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        if ($user && $user->role !== User::ROLE_ADMIN) {
            $this->error("{$email} already exists as a {$user->role}. Pick another e-mail (roles are changed in the web interface).");

            return self::FAILURE;
        }

        $user ??= new User(['email' => $email]);
        $user->fill(['name' => $this->option('name'), 'password' => $password]);      // hashed by the model cast
        $user->forceFill(['role' => User::ROLE_ADMIN, 'is_active' => true, 'college_id' => null, 'unit_id' => null, 'email_verified_at' => now()])->save();

        $this->info(($user->wasRecentlyCreated ? 'Administrator created: ' : 'Administrator password reset: ').$email);

        return self::SUCCESS;
    }
}
