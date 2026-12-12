<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Melbedran\RolePermession\Models\Role;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Helper\TerminalInputHelper;

class CreateOwner extends Command
{
    protected $signature = 'nexora:create-owner';

    protected $description = 'Create a platform owner locally with a private password prompt';

    public function handle(): int
    {
        $codepage = function_exists('sapi_windows_cp_get') ? sapi_windows_cp_get() : null;
        if ($codepage !== null) {
            // Symfony temporarily reads in the OEM codepage. Preload its reader
            // before that switch, while Composer can resolve UTF-8 folder names.
            class_exists(TerminalInputHelper::class);
            class_exists(MissingInputException::class);
        }
        try {
            $data = [
                'name' => $this->ownerInput('اسم مالك المنصة'),
                'email' => Str::lower(trim((string) $this->ownerInput('البريد الإلكتروني'))),
                'password' => $this->secret('كلمة المرور من 12 محرفًا على الأقل', false),
                'password_confirmation' => $this->secret('تأكيد كلمة المرور', false),
            ];
        } finally {
            if ($codepage !== null) {
                sapi_windows_cp_set($codepage);
            }
        }
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:140', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data) {
            $role = Role::where('name', 'owner')->firstOrFail();
            $owner = new Admin;
            $owner->fill(collect($data)->only(['name', 'email', 'password'])->all());
            $owner->forceFill(['super_admin' => true])->save();
            $owner->roles()->sync([$role->id]);
        });
        $this->info('تم إنشاء حساب المالك. تفعيل 2FA مطلوب قبل دخول لوحة العمل.');

        return self::SUCCESS;
    }

    protected function ownerInput(string $question): ?string
    {
        // Native readline preserves Arabic in Windows terminals without changing
        // PHP's filesystem codepage. Keep Symfony for redirected/test input.
        if (PHP_OS_FAMILY !== 'Windows' || !function_exists('readline') || !stream_isatty(STDIN)) {
            return $this->ask($question);
        }

        $this->newLine();
        $this->line(" {$question}:");
        $answer = readline(' > ');
        if ($answer === false) {
            throw new MissingInputException('Aborted.');
        }

        return trim($answer);
    }
}
