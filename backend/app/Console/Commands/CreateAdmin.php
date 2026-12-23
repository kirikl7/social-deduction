<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {email?}';
    protected $description = 'Создать администратора; пароль вводится скрыто и не попадает в аргументы процесса.';
    public function handle(): int
    {
        $email = mb_strtolower($this->argument('email') ?? $this->ask('Email администратора'));
        if (User::where('email', $email)->exists()) {
            $this->error('Адрес уже занят. Команда не повышает роль существующего пользователя.');
            return self::FAILURE;
        }
        $name = $this->ask('Имя', 'Администратор');
        $password = $this->secret('Пароль (от 12 символов, буквы и цифры)');
        $v = Validator::make(compact('email', 'name', 'password'), ['email' => 'required|email|max:255', 'name' => 'required|string|max:100', 'password' => ['required', \Illuminate\Validation\Rules\Password::min(12)->letters()->numbers()]]);
        if ($v->fails()) {
            $this->error($v->errors()->first());
            return self::FAILURE;
        }
        $user = new User(compact('email', 'name', 'password'));
        $user->role = 'ADMIN';
        $user->save();
        $this->info('Администратор создан.');
        return self::SUCCESS;
    }
}
