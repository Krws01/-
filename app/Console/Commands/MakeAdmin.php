<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'ops:make-admin {phone?} {--name=}';

    protected $description = 'Create an administrator or reset an existing account securely';

    public function handle(): int
    {
        $phone = Phone::normalize((string) ($this->argument('phone') ?? $this->ask('رقم الجوال')));
        if (!preg_match('/^\d{7,15}$/', $phone)) {
            $this->error('رقم الجوال غير صحيح.');

            return self::FAILURE;
        }

        $user = User::where('phone', $phone)->first();
        if ($user && !$this->confirm('الحساب موجود. ترفع صلاحيته لأدمن وتغيّر كلمة مروره؟')) {
            return self::SUCCESS;
        }

        $name = trim((string) ($this->option('name') ?: ($user?->name ?? $this->ask('اسم المسؤول'))));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->error('الاسم مطلوب (100 حرف كحد أقصى).');

            return self::FAILURE;
        }

        $password = (string) $this->secret('كلمة مرور قوية (16 حرفاً على الأقل)');
        if (strlen($password) < 16 || strlen($password) > 72) {
            $this->error('كلمة المرور يجب أن تكون بين 16 و72 بايت.');

            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('أعد كتابة كلمة المرور')) {
            $this->error('كلمتا المرور غير متطابقتين.');

            return self::FAILURE;
        }

        $attributes = [
            'name' => $name,
            'role' => 'admin',
            'is_active' => true,
            'password' => $password,
        ];
        if (!$user) {
            $attributes['phone'] = $phone;
            $attributes['profile_completed_at'] = now();
            $user = User::create($attributes);
        } else {
            $user->update($attributes);
        }

        $this->info('تم تجهيز حساب الإدارة. كلمة المرور ما انكتبت في سجل الأوامر.');

        return self::SUCCESS;
    }
}
