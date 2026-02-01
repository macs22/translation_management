<?php

namespace App\Services;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class TranslationService
{
    public function list(array $filters): LengthAwarePaginator
    {
        $query = Translation::query()
            ->select(['id', 'key', 'locale', 'value', 'created_at', 'updated_at'])
            ->with('tags:id,name');

        $query->when(
            $filters['locale'] ?? null,
            fn ($q, $locale) => $q->where('locale', $locale)
        );

        $query->when(
            $filters['key'] ?? null,
            fn ($q, $key) => $q->where('key', $key)
        );

        $query->when(
            $filters['tag'] ?? null,
            fn ($q, $tag) => $q->whereHas(
                'tags',
                fn ($tags) => $tags->where('name', Str::lower(trim((string) $tag)))
            )
        );

        $query->when(
            $filters['search'] ?? null,
            function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('key', 'like', "%{$search}%")
                        ->orWhere('value', 'like', "%{$search}%");
                });
            }
        );

        $perPage = (int) ($filters['per_page'] ?? 50);

        return $query->orderBy('id')->paginate($perPage);
    }

    public function create(array $data): Translation
    {
        $translation = Translation::create(Arr::only($data, ['key', 'locale', 'value']));
        $this->syncTags($translation, $data['tags'] ?? []);

        return $translation->load('tags:id,name');
    }

    public function update(Translation $translation, array $data): Translation
    {
        $translation->fill(Arr::only($data, ['key', 'locale', 'value']));
        $translation->save();

        if (array_key_exists('tags', $data)) {
            $this->syncTags($translation, $data['tags'] ?? []);
        }

        return $translation->load('tags:id,name');
    }

    public function exportByLocale(string $locale): array
    {
        return Translation::query()
            ->where('locale', $locale)
            ->select(['key', 'value'])
            ->orderBy('key')
            ->pluck('value', 'key')
            ->toArray();
    }

    private function syncTags(Translation $translation, array $tags): void
    {
        $normalized = collect($tags)
            ->filter()
            ->map(fn ($tag) => Str::lower(trim((string) $tag)))
            ->filter()
            ->unique()
            ->values();

        if ($normalized->isEmpty()) {
            $translation->tags()->sync([]);
            return;
        }

        $existing = Tag::query()
            ->whereIn('name', $normalized)
            ->get()
            ->keyBy('name');

        $tagIds = [];

        foreach ($normalized as $name) {
            $tagIds[] = $existing[$name]->id ?? Tag::create(['name' => $name])->id;
        }

        $translation->tags()->sync($tagIds);
    }
}
