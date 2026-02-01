<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListTranslationsRequest;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Models\Translation;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranslationController extends Controller
{
    public function __construct(private readonly TranslationService $translations)
    {
    }

    public function index(ListTranslationsRequest $request): JsonResponse
    {
        $results = $this->translations->list($request->validated());

        return response()->json($results);
    }

    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translations->create($request->validated());

        return response()->json($translation, 201);
    }

    public function show(Translation $translation): JsonResponse
    {
        return response()->json($translation->load('tags:id,name'));
    }

    public function update(UpdateTranslationRequest $request, Translation $translation): JsonResponse
    {
        $translation = $this->translations->update($translation, $request->validated());

        return response()->json($translation);
    }

    public function export(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'max:10'],
        ]);

        return response()->json(
            $this->translations->exportByLocale($validated['locale'])
        );
    }
}
