<?php

use App\Models\QicEvidence;
use App\Models\QicIssue;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('qic:evidence-check', function () {
    $missing = 0;
    foreach (QicEvidence::cursor() as $evidence) {
        $disk = Storage::disk('local');
        if (! $disk->exists($evidence->path) || hash_file('sha256', $disk->path($evidence->path)) !== $evidence->sha256) {
            $this->error('Evidence #'.$evidence->id.' hilang atau checksum tidak cocok.');
            $missing++;
        }
    }
    $this->info(QicIssue::count().' issue | '.QicEvidence::count().' evidence | '.$missing.' masalah');

    return $missing ? 1 : 0;
})->purpose('Memeriksa keberadaan dan integritas evidence database QICResolve');

Artisan::command('qic:user-create {role} {email} {username?}', function () {
    $password = $this->secret('Password awal');
    $input = [
        'name' => $this->ask('Nama lengkap'),
        'email' => strtolower(trim($this->argument('email'))),
        'username' => $this->argument('username') === null ? null : strtolower($this->argument('username')),
        'role' => $this->argument('role'),
        'password' => $password,
        'password_confirmation' => $this->secret('Ulangi password awal'),
    ];
    $validator = Validator::make($input, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        'username' => ['nullable', 'string', 'regex:/^[a-z0-9][a-z0-9._-]{2,39}$/D', 'unique:users,username'],
        'role' => ['required', Rule::in(User::WORKSPACE_ROLES)],
        'password' => ['required', 'string', 'max:128', Password::default(), 'confirmed'],
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    if (str_contains($password, "\0")) {
        $this->error('Password mengandung karakter yang tidak dapat digunakan.');

        return 1;
    }

    if (config('hashing.driver') === 'bcrypt' && strlen($password) > 72) {
        $this->error('Untuk penyimpanan bcrypt, password maksimal 72 byte.');

        return 1;
    }

    $user = new User(['name' => $input['name'], 'email' => $input['email'], 'password' => $password]);
    $user->role = $input['role'];
    $user->username = $input['username'];

    if (app()->isProduction() && $user->isDemoAccount()) {
        $this->error('Alamat akun demo tidak dapat digunakan di produksi.');

        return 1;
    }

    $user->save();
    $this->info('Akun dibuat. Pengguna perlu memverifikasi email sebelum mengakses workspace.');

    return 0;
})->purpose('Membuat akun internal QICResolve dengan role yang ditetapkan administrator');
