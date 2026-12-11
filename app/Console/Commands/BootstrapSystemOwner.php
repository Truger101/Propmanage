<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

#[Signature('app:bootstrap-system-owner {--name=} {--phone=} {--pin=}')]
#[Description('Create the initial System Owner when no accounts exist.')]
class BootstrapSystemOwner extends Command
{
    public function handle(): int
    {
        if (! app()->runningInConsole()) {
            $this->error('This command can only run from the console.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('System Owner name');
        $phoneNumber = $this->option('phone') ?: $this->ask('System Owner phone (+254XXXXXXXXX)');
        $pin = $this->option('pin') ?: $this->secret('4-digit PIN');

        $validator = Validator::make([
            'name' => $name,
            'phone_number' => $phoneNumber,
            'pin' => $pin,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'regex:/^\+254[0-9]{9}$/', 'unique:users,phone_number'],
            'pin' => ['required', 'string', 'regex:/^[0-9]{4}$/'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $phoneNumber, $pin): void {
                DB::table('user_creation_locks')->where('id', 1)->lockForUpdate()->first();

                if (User::query()->exists()) {
                    throw ValidationException::withMessages([
                        'user' => 'The initial System Owner has already been created.',
                    ]);
                }

                User::query()->create([
                    'name' => $name,
                    'phone_number' => $phoneNumber,
                    'pin' => $pin,
                    'role' => UserRole::SystemOwner,
                ]);
            });
        } catch (ValidationException $exception) {
            $this->error($exception->validator->errors()->first());

            return self::FAILURE;
        }

        $this->info('Initial System Owner created.');

        return self::SUCCESS;
    }
}
