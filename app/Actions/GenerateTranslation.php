<?php

namespace App\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

class GenerateTranslation
{
    public function __invoke(array $texts): array
    {
        $lock = Cache::lock('nexora.local-translation.cpu', 105);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['translation' => 'الترجمة مشغولة الآن. أعد المحاولة بعد قليل.']);
        }
        try {
            $result = Process::path(base_path())->timeout(config('translation.timeout'))->input(json_encode(['locale' => 'en', 'texts' => array_values($texts)], JSON_THROW_ON_ERROR))
                ->run([config('translation.node'), base_path('tools/local-translation/worker.mjs')]);
            if (! $result->successful()) {
                throw new \RuntimeException('Local translation unavailable.');
            }
            $output = json_decode($result->output(), true, 16, JSON_THROW_ON_ERROR);
            if (! is_array($output['translations'] ?? null) || count($output['translations']) !== count($texts)) {
                throw new \RuntimeException('Invalid translation result.');
            }
            foreach ($output['translations'] as $text) {
                if (! is_string($text) || mb_strlen($text) > 6000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]|<[^>]+>/u', $text)) {
                    throw new \RuntimeException('Invalid translated text.');
                }
            }

            return array_combine(array_keys($texts), $output['translations']);
        } catch (\Throwable $error) {
            throw ValidationException::withMessages(['translation' => 'تعذّر تشغيل الترجمة المحلية. تأكد من تجهيز النموذج ثم أعد المحاولة.']);
        } finally {
            $lock->release();
        }
    }
}
