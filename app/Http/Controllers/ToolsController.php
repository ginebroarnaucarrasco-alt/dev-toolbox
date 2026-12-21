<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ToolsController extends Controller
{
    public function json(): View
    {
        return view('tools.json');
    }

    public function encoder(): View
    {
        return view('tools.encoder');
    }

    public function generator(): View
    {
        return view('tools.generator');
    }

    public function generateIds(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:uuid,ulid'],
            'count' => ['nullable', 'integer', 'min:1', 'max:25'],
            'uppercase' => ['nullable', 'boolean'],
        ]);

        $count = (int) ($data['count'] ?? 5);
        $uppercase = (bool) ($data['uppercase'] ?? false);

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $value = $data['type'] === 'ulid'
                ? (string) Str::ulid()
                : (string) Str::uuid();

            $items[] = $uppercase ? strtoupper($value) : strtolower($value);
        }

        return response()->json(['items' => $items]);
    }

    public function generateHash(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'bcrypt_rounds' => ['nullable', 'integer', 'min:4', 'max:14'],
        ]);

        $text = $data['text'];
        $rounds = (int) ($data['bcrypt_rounds'] ?? 10);

        return response()->json([
            'md5' => hash('md5', $text),
            'sha1' => hash('sha1', $text),
            'sha256' => hash('sha256', $text),
            'sha512' => hash('sha512', $text),
            'crc32' => hash('crc32b', $text),
            'bcrypt' => Hash::make($text, ['rounds' => $rounds]),
        ]);
    }

    public function verifyBcrypt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'hash' => ['required', 'string', 'max:255'],
        ]);

        return response()->json([
            'valid' => Hash::check($data['text'], $data['hash']),
        ]);
    }

    public function regex(): View
    {
        return view('tools.regex');
    }

    public function timestamp(): View
    {
        return view('tools.timestamp');
    }

    public function jwt(): View
    {
        return view('tools.jwt');
    }

    public function diff(): View
    {
        return view('tools.diff');
    }

    public function colors(): View
    {
        return view('tools.colors');
    }

    public function markdown(): View
    {
        return view('tools.markdown');
    }
}
