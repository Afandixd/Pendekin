<?php

namespace App\Http\Controllers;

use App\Models\Link;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
            'alias' => [
                'nullable',
                'regex:/^[A-Za-z0-9-]+$/',
                'max:50',
                'unique:links,code',
                'not_in:health,api',
            ],
            // Opsional: memungkinkan membuat link nonaktif/kedaluwarsa untuk uji skenario 410.
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $code = $data['alias'] ?? $this->generateCode();

        $link = Link::create([
            'code' => $code,
            'target_url' => $data['url'],
            'is_active' => $data['is_active'] ?? true,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return response()->json([
            'code' => $link->code,
            'short_url' => url('/'.$link->code),
            'target_url' => $link->target_url,
            'is_active' => $link->is_active,
            'expires_at' => $link->expires_at?->toDateTimeString(),
        ], 201);
    }

    private function generateCode(): string
    {
        do {
            $code = Str::random(6);
        } while (Link::where('code', $code)->exists());

        return $code;
    }
}