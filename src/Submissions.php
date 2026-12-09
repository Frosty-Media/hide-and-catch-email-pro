<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

/**
 * Class Submissions
 * Submissions are stored as multiple post meta rows under the same key used by Pro 1.x, so existing submission logs
 * carry over. Each row is an array with the keys id, created, date, name, email, message, send_copy, hash,
 * activated, attempts and verified.
 *
 * Rows written by 1.x have no id/created/attempts; they are still read and can still be verified by key.
 * @package HideAndCatchEmailPro
 */
final class Submissions
{

    public const string META_KEY = '_hace_email_verification';
    public const int MAX_ATTEMPTS = 5;
    public const string STATUS_ACTIVE = 'active';
    public const string STATUS_INACTIVE = 'inactive';
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const int KEY_LENGTH = 10;

    /**
     * Whether a row has been verified.
     * @param array<string, mixed> $row Row.
     * @return bool
     */
    public static function isVerified(array $row): bool
    {
        return ($row['activated'] ?? '') === self::STATUS_ACTIVE;
    }

    /**
     * All valid submission rows for a post, newest first.
     * @param int $post_id Post ID.
     * @return list<array<string, mixed>>
     */
    public function all(int $post_id): array
    {
        $rows = get_post_meta($post_id, self::META_KEY);

        // 1.x could store stray string rows; ignore anything that isn't a submission.
        $rows = array_values(array_filter(is_array($rows) ? $rows : [], 'is_array'));

        usort($rows, static fn(array $a, array $b): int => (int)($b['created'] ?? 0) <=> (int)($a['created'] ?? 0));

        return $rows;
    }

    /**
     * Find a submission by id.
     * @param int $post_id Post ID.
     * @param string $id Submission id.
     * @return array<string, mixed>|null
     */
    public function find(int $post_id, string $id): ?array
    {
        if ($id === '') {
            return null;
        }

        return array_find($this->all($post_id), static fn(array $row): bool => ($row['id'] ?? '') === $id);
    }

    /**
     * Store a new, unverified submission.
     * @param int $post_id Post ID.
     * @param array<string, mixed> $data Normalized form data.
     * @return array<string, mixed>
     */
    public function create(int $post_id, array $data): array
    {
        $row = [
            'id' => wp_generate_uuid4(),
            'created' => time(),
            'date' => wp_date(get_option('date_format') . ' ' . get_option('time_format')),
            'name' => (string)$data['name'],
            'email' => (string)$data['email'],
            'message' => (string)$data['message'],
            'send_copy' => !empty($data['send_copy']),
            'hash' => $this->generateKey(),
            'activated' => self::STATUS_INACTIVE,
            'attempts' => 0,
        ];

        add_post_meta($post_id, self::META_KEY, $row);

        return $row;
    }

    /**
     * Check a key. Returns [row, newly_verified] on success, null on failure.
     *
     * Verifying an already-verified submission succeeds again (without re-notifying), so a link pre-fetched by an
     * email scanner doesn't lock the visitor out.
     * @param int $post_id Post ID.
     * @param string $id Submission id, or '' to match the key against any submission.
     * @param string $key Key entered by the visitor.
     * @return array{0: array<string, mixed>, 1: bool}|null
     */
    public function verify(int $post_id, string $id, string $key): ?array
    {
        $key = strtoupper(preg_replace('/\s+/', '', $key) ?? '');

        if ($key === '') {
            return null;
        }

        foreach ($this->all($post_id) as $row) {
            if ($id !== '' && ($row['id'] ?? '') !== $id) {
                continue;
            }

            $expected = strtoupper((string)($row['hash'] ?? ''));
            $active = self::isVerified($row);

            if ($expected === '' || (!$active && (int)($row['attempts'] ?? 0) >= self::MAX_ATTEMPTS)) {
                continue;
            }

            if (hash_equals($expected, $key)) {
                if ($active) {
                    return [$row, false];
                }

                $updated = $row;
                $updated['activated'] = self::STATUS_ACTIVE;
                $updated['verified'] = time();
                update_post_meta($post_id, self::META_KEY, $updated, $row);

                return [$updated, true];
            }

            if ($id !== '') {
                $updated = $row;
                $updated['attempts'] = (int)($row['attempts'] ?? 0) + 1;
                update_post_meta($post_id, self::META_KEY, $updated, $row);

                return null;
            }
        }

        return null;
    }

    /**
     * Whether a submission is still waiting for its key.
     * @param int $post_id Post ID.
     * @param string $id Submission id.
     * @return bool
     */
    public function isPending(int $post_id, string $id): bool
    {
        $row = $this->find($post_id, $id);

        return $row !== null && !self::isVerified($row) && (int)($row['attempts'] ?? 0) < self::MAX_ATTEMPTS;
    }

    /**
     * Stable fingerprint for a row (1.x rows have no id).
     * @param array<string, mixed> $row Row.
     * @return string
     */
    public function fingerprint(array $row): string
    {
        return md5(maybe_serialize($row));
    }

    /**
     * Delete rows by fingerprint.
     * @param int $post_id Post ID.
     * @param string[] $fingerprints Fingerprints.
     * @return int
     */
    public function delete(int $post_id, array $fingerprints): int
    {
        $deleted = 0;

        foreach ($this->all($post_id) as $row) {
            if (
                in_array($this->fingerprint($row), $fingerprints, true) &&
                delete_post_meta($post_id, self::META_KEY, $row)
            ) {
                ++$deleted;
            }
        }

        return $deleted;
    }

    /**
     * Ten characters without the easily confused 0/O and 1/I, so it is easy to type from an email.
     * @return string
     */
    private function generateKey(): string
    {
        $key = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < self::KEY_LENGTH; $i++) {
            $key .= self::ALPHABET[random_int(0, $max)];
        }

        return $key;
    }
}
