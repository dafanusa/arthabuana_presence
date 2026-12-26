<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Role;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('abp:bootstrap-admin {username} {email} {--name=}', function () {
    $username = Str::lower(trim($this->argument('username')));
    $email = Str::lower(trim($this->argument('email')));
    $name = trim($this->option('name') ?: $this->ask('Nama Super Admin'));

    if (! preg_match('/^[a-z0-9._-]{3,64}$/', $username) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
        $this->error('Username, email, atau nama tidak valid.');
        return 1;
    }

    if (User::where('username', $username)->orWhere('email', $email)->exists()) {
        $this->error('Username atau email sudah digunakan.');
        return 1;
    }

    $password = $this->secret('Password (minimal 12 karakter)');
    $confirmation = $this->secret('Ulangi password');

    if (mb_strlen($password ?? '') < 12 || $password !== $confirmation) {
        $this->error('Password terlalu pendek atau konfirmasi tidak cocok.');
        return 1;
    }

    DB::transaction(function () use ($username, $email, $name, $password) {
        $role = Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Super Admin']);
        $user = User::create([
            'role_id' => $role->id,
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        DB::table('audit_logs')->insert([
            'actor_user_id' => $user->id,
            'action' => 'bootstrap.super_admin',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'after_data' => json_encode(['username' => $username]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    $this->info('Akun Super Admin berhasil dibuat.');
    return 0;
})->purpose('Create the first Super Admin account securely');
