<?php

namespace App\Models\Concerns;

use App\Models\ContentTranslation;
use Melbedran\Multira\Traits\Translatable;

trait TranslatesContent
{
    public function scopeSearchText($query, string $term, array $fields)
    {
        $translatedIds = [];
        if (app()->getLocale() === 'en') {
            // Validate candidate hashes in PHP on both MySQL and SQLite. A stale
            // translation must not become searchable after its source changed.
            $candidates = (clone $query)->setEagerLoads(['contentTranslations' => fn ($translations) => $translations
                ->where('locale', 'en')->whereIn('field', $fields)->where('value', 'like', '%'.$term.'%')])
                ->whereHas('contentTranslations', fn ($translations) => $translations
                    ->where('locale', 'en')->whereIn('field', $fields)->where('value', 'like', '%'.$term.'%'))
                ->get(array_merge([$this->qualifyColumn('id')], $fields));
            $translatedIds = $candidates->filter(fn ($record) => $record->contentTranslations->contains(
                fn ($translation) => hash_equals($translation->source_hash, hash('sha256', (string) $record->getAttribute($translation->field)))
            ))->modelKeys();
        }

        return $query->where(function ($search) use ($term, $fields, $translatedIds) {
            foreach ($fields as $field) {
                $search->orWhere($this->qualifyColumn($field), 'like', '%'.$term.'%');
            }
            if ($translatedIds) {
                $search->orWhereIn($this->qualifyColumn('id'), $translatedIds);
            }
        });
    }

    use Translatable;

    // Multira's global JSON deletion hook would affect identical text in another store.
    protected static function bootTranslatable(): void {}

    public function contentTranslations()
    {
        return $this->morphMany(ContentTranslation::class, 'translatable');
    }

    public function getTranslatableAttributes(): array
    {
        return array_keys(config('translation.groups.'.$this->getTable().'.fields', []));
    }

    public function sourceHash(): string
    {
        return hash('sha256', json_encode($this->only($this->getTranslatableAttributes()), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function getTranslation(string $field, ?string $locale = null): ?string
    {
        abort_unless(in_array($field, $this->getTranslatableAttributes(), true), 422);
        $locale ??= app()->getLocale();
        $source = $this->getAttribute($field);
        if ($locale === 'ar' || $source === null || trim($source) === '') {
            return $source;
        }
        if ($locale !== 'en') {
            return $source;
        }
        $this->loadMissing('contentTranslations');
        $translation = $this->contentTranslations->first(fn ($row) => $row->field === $field && $row->locale === $locale
            && hash_equals($row->source_hash, hash('sha256', $source)));

        return $translation?->value ?? $source;
    }

    public function hasTranslationFor(string $field, ?string $locale = null): bool
    {
        $locale ??= app()->getLocale();
        if ($locale === 'ar') {
            return trim((string) $this->getAttribute($field)) !== '';
        }
        $this->loadMissing('contentTranslations');

        return $this->contentTranslations->contains(fn ($row) => $row->field === $field && $row->locale === $locale
            && hash_equals($row->source_hash, hash('sha256', (string) $this->getAttribute($field))));
    }

    public function getLocalizedValue(string $field, ?string $locale = null): ?string
    {
        return $this->getTranslation($field, $locale);
    }

    public function resolveTranslationsForField(string $field, ?string $sourceText = null): array
    {
        return ['en' => $this->hasTranslationFor($field, 'en') ? $this->getTranslation($field, 'en') : null];
    }

    public function getTranslationFromJson(string $sourceText, string $locale): ?string
    {
        throw new \LogicException('Catalog translations require a record and a field, not a global source-text key.');
    }

    public function addTranslationToJson(string $sourceText, string $locale, string $translation): void
    {
        throw new \LogicException('Use the scoped catalog translation controller.');
    }

    public function removeTranslationFromJson(string $sourceText, string $locale): void {}
}
