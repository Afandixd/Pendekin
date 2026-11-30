<?php

namespace App\Http\Controllers;

use App\Models\Link;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Tanpa header, link tetap dibuat tapi tidak punya pemilik (tidak muncul di daftar siapa pun).
        $token = $this->ownerToken($request, required: false);

        // Alias yang sudah dipakai link milik sendiri = perbarui link itu; milik orang lain tetap ditolak (unik).
        $existing = $token && is_string($request->input('alias'))
            ? Link::where('code', $request->input('alias'))->where('owner_token', $token)->first()
            : null;

        $data = $request->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
            'alias' => [
                'nullable',
                'regex:/^[A-Za-z0-9_ -]+$/',
                'max:50',
                Rule::unique('links', 'code')->ignore($existing?->id),
                'not_in:health,api',
            ],
            // Opsional: memungkinkan membuat link nonaktif/kedaluwarsa untuk uji skenario 410.
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $attributes = [
            'target_url' => $data['url'],
            'is_active' => $data['is_active'] ?? true,
            'expires_at' => $data['expires_at'] ?? null,
        ];

        if ($existing) {
            $existing->update($attributes);
            Cache::forget('link:'.$existing->code);

            return response()->json($this->present($existing), 200);
        }

        $link = Link::create($attributes + [
            'code' => $data['alias'] ?? $this->generateCode(),
            'owner_token' => $token,
        ]);

        return response()->json($this->present($link), 201);
    }

    public function index(Request $request): JsonResponse
    {
        $links = Link::where('owner_token', $this->ownerToken($request))
            ->withCount('clicks')
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $links->map(fn (Link $link) => $this->present($link) + ['clicks' => $link->clicks_count]),
        ]);
    }

    public function stats(Request $request, string $code): JsonResponse
    {
        $link = $this->ownedLink($request, $code);

        $perDay = $link->clicks()
            ->selectRaw('DATE(clicked_at) as date, COUNT(*) as clicks')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => ['date' => (string) $row->date, 'clicks' => (int) $row->clicks]);

        return response()->json([
            'code' => $link->code,
            'total_clicks' => $perDay->sum('clicks'),
            'per_day' => $perDay,
        ]);
    }

    public function deactivate(Request $request, string $code): JsonResponse
    {
        return $this->setActive($request, $code, false);
    }

    public function activate(Request $request, string $code): JsonResponse
    {
        return $this->setActive($request, $code, true);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $link = $this->ownedLink($request, $code);
        $link->delete(); // data klik ikut terhapus (cascadeOnDelete)
        Cache::forget('link:'.$link->code);

        return response()->json(['code' => $link->code, 'deleted' => true]);
    }

    private function setActive(Request $request, string $code, bool $active): JsonResponse
    {
        $link = $this->ownedLink($request, $code);
        $link->update(['is_active' => $active]);

        // Tanpa ini redirect masih memakai data cache lama sampai TTL habis.
        Cache::forget('link:'.$link->code);

        return response()->json($this->present($link));
    }

    /** Link milik token pada request; link milik orang lain diperlakukan sama dengan tidak ada (404). */
    private function ownedLink(Request $request, string $code): Link
    {
        return Link::where('code', $code)
            ->where('owner_token', $this->ownerToken($request))
            ->firstOrFail();
    }

    private function ownerToken(Request $request, bool $required = true): ?string
    {
        $token = $request->header('X-Owner-Token');

        if ($token === null || $token === '') {
            abort_if($required, 401, 'Header X-Owner-Token wajib diisi.');

            return null;
        }

        abort_unless(preg_match('/^[A-Za-z0-9-]{16,64}$/', $token), 422, 'X-Owner-Token harus 16-64 karakter huruf, angka, atau tanda hubung.');

        return $token;
    }

    private function present(Link $link): array
    {
        return [
            'code' => $link->code,
            'short_url' => url('/'.$link->code),
            'target_url' => $link->target_url,
            'is_active' => $link->is_active,
            'expires_at' => $link->expires_at?->toDateTimeString(),
        ];
    }

    private function generateCode(): string
    {
        do {
            $code = Str::random(6);
        } while (Link::where('code', $code)->exists());

        return $code;
    }
}
