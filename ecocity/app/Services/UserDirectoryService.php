<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserDirectoryService
{
    public function query(array $f): Builder
    {
        $q = User::query()->with(['memberships' => fn ($m) => $m->whereNull('left_at')->with('team')]);

        if (filled($f['q'] ?? null)) {
            $like = fn (string $v) => '%'.addcslashes($v, '%_\\').'%';
            $term = trim($f['q']);
            $digits = preg_match('/^[\d\s()+\-]+$/', $term) ? preg_replace('/\D/', '', $term) : '';
            $q->where(function (Builder $w) use ($term, $digits, $like) {
                $w->where('name', 'like', $like($term))->orWhere('email', 'like', $like($term));
                if ($digits !== '') {
                    $w->orWhere('phone', 'like', $like($digits));
                    if (str_starts_with($digits, '8')) {
                        $w->orWhere('phone', 'like', $like('+7'.substr($digits, 1)));
                    }
                }
            });
        }

        $active = fn (Builder $m) => $m->whereNull('left_at');
        match ($f['team'] ?? null) {
            'with' => $q->whereHas('memberships', $active),
            'without' => $q->whereDoesntHave('memberships', $active),
            default => null,
        };
        if (filled($f['state'] ?? null)) {
            $q->where('is_blocked', $f['state'] === 'blocked');
        }

        return $q->orderBy($f['sort'] ?? 'created_at', $f['dir'] ?? 'desc')->orderBy('id');
    }
}
