<?php

namespace App\Http\Controllers;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Support\Facades\Cache;

class RedirectController extends Controller
{
    public function redirect(string $code)
    {
        $link = Cache::remember(
            'link:' . $code,
            60,
            function () use ($code) {
                $link = Link::where('code', $code)->first();

                if (!$link) {
                    return null;
                }

                return [
                    'id' => $link->id,
                    'target_url' => $link->target_url,
                    'is_active' => $link->is_active,
                    'expires_at' => $link->expires_at?->toDateTimeString(),
                ];
            }
        );

        if (!$link) {
            abort(404, 'Short link tidak ditemukan.');
        }

        // if (!$link['is_active']) {
        //     abort(410, 'Short link sudah dinonaktifkan.');
        // }

        if ($link['expires_at'] && now()->isAfter($link['expires_at'])) {
            abort(410, 'Short link sudah kedaluwarsa.');
        }

        // Hanya redirect yang berhasil dihitung sebagai klik. Entri cache versi lama (tanpa id) dilewati sampai TTL habis.
        if (isset($link['id'])) {
            Click::create(['link_id' => $link['id'], 'clicked_at' => now()]);
        }

        return redirect()->away($link['target_url'], 302);
    }
}
