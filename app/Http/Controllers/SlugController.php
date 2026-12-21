<?php

namespace App\Http\Controllers;

use App\Models\SlugHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SlugController extends Controller
{
    /** @var array<int, string> */
    private const SPANISH_STOP_WORDS = [
        'a', 'al', 'algo', 'ante', 'como', 'con', 'de', 'del', 'desde',
        'e', 'el', 'en', 'entre', 'es', 'esa', 'ese', 'eso', 'esta',
        'este', 'esto', 'la', 'las', 'le', 'les', 'lo', 'los', 'mas',
        'me', 'mi', 'o', 'para', 'pero', 'por', 'que', 'se', 'si',
        'sin', 'sobre', 'su', 'sus', 'te', 'tu', 'un', 'una', 'unas',
        'uno', 'unos', 'y', 'ya',
    ];

    public function index(): View
    {
        return view('tools.slug', [
            'history' => SlugHistory::latest()->limit(25)->get(),
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:2000'],
            'separator' => ['nullable', 'string', 'max:5'],
            'lowercase' => ['nullable', 'boolean'],
            'remove_stopwords' => ['nullable', 'boolean'],
            'max_length' => ['nullable', 'integer', 'min:0', 'max:300'],
            'prefix' => ['nullable', 'string', 'max:60'],
            'suffix' => ['nullable', 'string', 'max:60'],
            'save' => ['nullable', 'boolean'],
        ]);

        $rawText = trim((string) ($data['text'] ?? ''));
        $separator = $data['separator'] ?? '-';
        if ($separator === '') {
            $separator = '-';
        }
        $lowercase = (bool) ($data['lowercase'] ?? true);
        $removeStopwords = (bool) ($data['remove_stopwords'] ?? false);
        $maxLength = (int) ($data['max_length'] ?? 0);
        $prefix = trim((string) ($data['prefix'] ?? ''));
        $suffix = trim((string) ($data['suffix'] ?? ''));

        $processed = $rawText;
        if ($removeStopwords && $processed !== '') {
            $words = preg_split('/\s+/u', $processed) ?: [];
            $filtered = array_filter($words, function (string $word): bool {
                $normalized = Str::lower(Str::ascii(preg_replace('/[^\pL\pN]/u', '', $word) ?? ''));

                return $normalized !== '' && ! in_array($normalized, self::SPANISH_STOP_WORDS, true);
            });
            if (count($filtered) > 0) {
                $processed = implode(' ', $filtered);
            }
        }

        $slug = $processed === '' ? '' : Str::slug($processed, $separator, 'es');

        if (! $lowercase && $rawText !== '') {
            $ascii = Str::ascii($processed);
            $cleaned = preg_replace('/[^A-Za-z0-9]+/', $separator, $ascii) ?? '';
            $slug = trim($cleaned, $separator);
        }

        if ($prefix !== '' && $slug !== '') {
            $slug = $prefix.$slug;
        }
        if ($suffix !== '' && $slug !== '') {
            $slug = $slug.$suffix;
        }

        if ($maxLength > 0 && mb_strlen($slug) > $maxLength) {
            $slug = rtrim(mb_substr($slug, 0, $maxLength), $separator);
        }

        $baseForCases = Str::slug($rawText, ' ', 'es');
        $variants = [
            'kebab' => Str::kebab(Str::studly($baseForCases)),
            'snake' => Str::snake(Str::studly($baseForCases)),
            'screaming_snake' => strtoupper(Str::snake(Str::studly($baseForCases))),
            'camel' => Str::camel($baseForCases),
            'pascal' => Str::studly($baseForCases),
            'title' => Str::title($rawText),
        ];

        $savedEntry = null;
        if (! empty($data['save']) && $rawText !== '' && $slug !== '') {
            $savedEntry = SlugHistory::create([
                'original' => $rawText,
                'slug' => $slug,
                'separator' => $separator,
                'lowercase' => $lowercase,
            ]);
        }

        return response()->json([
            'slug' => $slug,
            'length' => mb_strlen($slug),
            'word_count' => $rawText === '' ? 0 : count(preg_split('/\s+/u', $rawText) ?: []),
            'variants' => $variants,
            'saved' => $savedEntry,
        ]);
    }

    public function destroyHistory(SlugHistory $slugHistory): JsonResponse
    {
        $slugHistory->delete();

        return response()->json(['deleted' => true]);
    }

    public function clearHistory(): JsonResponse
    {
        SlugHistory::query()->delete();

        return response()->json(['cleared' => true]);
    }
}
