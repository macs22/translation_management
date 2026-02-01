<?php

namespace App\Console\Commands;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:generate 
        {--count=100000 : Total translations to generate}
        {--batch=1000 : Insert batch size}
        {--locales=en,fr,es,de,it : Comma separated locales}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate translations and tag data for testing';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->option('count');
        $batchSize = (int) $this->option('batch');
        $locales = array_filter(array_map('trim', explode(',', (string) $this->option('locales'))));

        if ($count < 1 || $batchSize < 1 || empty($locales)) {
            $this->error('Invalid options. Ensure count, batch, and locales are valid.');
            return self::FAILURE;
        }

        $tagNames = ['mobile', 'web', 'desktop'];
        $tagIds = Tag::query()
            ->whereIn('name', $tagNames)
            ->pluck('id', 'name')
            ->all();

        foreach ($tagNames as $name) {
            if (! isset($tagIds[$name])) {
                $tagIds[$name] = Tag::create(['name' => $name])->id;
            }
        }

        $this->info("Generating {$count} translations...");
        $now = now();
        $created = 0;

        while ($created < $count) {
            $batchCount = min($batchSize, $count - $created);
            $rows = [];
            $keys = [];

            for ($i = 1; $i <= $batchCount; $i++) {
                $index = $created + $i;
                $key = "sample.key.{$index}";
                $keys[] = $key;

                $rows[] = [
                    'key' => $key,
                    'locale' => Arr::random($locales),
                    'value' => Str::headline("value {$index}"),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('translations')->insert($rows);

            $translations = Translation::query()
                ->whereIn('key', $keys)
                ->get(['id', 'key']);

            $pivot = [];
            foreach ($translations as $translation) {
                $attach = Arr::random(array_values($tagIds), random_int(1, 3));
                foreach ((array) $attach as $tagId) {
                    $pivot[] = [
                        'translation_id' => $translation->id,
                        'tag_id' => $tagId,
                    ];
                }
            }

            if ($pivot) {
                DB::table('translation_tag')->insert($pivot);
            }

            $created += $batchCount;
            $this->line("Inserted {$created}/{$count}...");
        }

        $this->info('Done.');
        return self::SUCCESS;
    }
}
