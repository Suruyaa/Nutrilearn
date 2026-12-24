<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class UymAuthService
{
    public function isAllowedCampusEmail(string $email): bool
    {
        $domains = config('nutrilearn.auth.allowed_email_domains', ['uym.ac.id', 'student.uym.ac.id']);
        if (empty($domains)) {
            return true;
        }

        $email = strtolower(trim($email));
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return false;
        }
        $domain = $parts[1];

        foreach ($domains as $allowed) {
            $allowed = strtolower(trim($allowed));
            if ($domain === $allowed || str_ends_with($domain, '.' . $allowed)) {
                return true;
            }
        }

        return false;
    }

    // Maps official UYM SSO JWT claims (requires matching college_id).
    public function syncFromOfficialSsoClaims(array $claims): ?User
    {
        $expectedCollege = (string) config('nutrilearn.auth.uym_college_id', '041105');
        if (($claims['college_id'] ?? '') !== $expectedCollege) {
            return null;
        }

        $username = trim((string) ($claims['username'] ?? ''));
        $name = trim((string) ($claims['name'] ?? ''));
        if ($username === '' || $name === '') {
            return null;
        }

        $rawRole = strtoupper((string) ($claims['role'] ?? 'ROLE_MAHASISWA'));
        $role = match ($rawRole) {
            'ROLE_ADMIN' => 'admin',
            'ROLE_DOSEN' => 'dosen',
            default => 'mahasiswa',
        };

        $prodi = is_array($claims['prodi'] ?? null)
            ? implode(', ', $claims['prodi'])
            : (string) ($claims['prodi'] ?? 'Ilmu Gizi');

        $email = strtolower($username) . '@uym.ac.id';

        return User::updateOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'prodi' => $prodi ?: 'Ilmu Gizi',
                'auth_provider' => 'uym_sso',
                'uym_external_id' => $claims['uuid'] ?? null,
                'password' => Str::random(32),
            ]
        );
    }
}
