<?php
/**
 * Minimal Supabase REST (PostgREST) client. Runs on the server only, so the key never
 * reaches the browser.
 *
 *   $db->select('readings', ['session_id' => 'eq.3', 'order' => 'id.asc', 'limit' => 1000]);
 */
class Supabase {
    public function __construct(private string $url, private string $key, private int $timeout = 5) {}

    public static function fromConfig(): self {
        if (SUPABASE_URL === '' || SUPABASE_KEY === '') {
            throw new SupabaseException('Supabase is not configured (config/local.php)');
        }
        return new self(SUPABASE_URL, SUPABASE_KEY);
    }

    /** @return array<int, array<string, mixed>> rows */
    public function select(string $table, array $query = []): array {
        $query += ['select' => '*'];
        $ch = curl_init($this->url . '/rest/v1/' . rawurlencode($table) . '?' . http_build_query($query));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => ['apikey: ' . $this->key, 'Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new SupabaseException('Supabase unreachable: ' . $err);
        }
        $data = json_decode($body, true);
        if ($code >= 400 || !is_array($data)) {
            $e = new SupabaseException('Supabase error ' . $code . ': ' . (is_array($data) ? ($data['message'] ?? '') : substr($body, 0, 200)));
            $e->pgCode = is_array($data) ? (string)($data['code'] ?? '') : '';
            throw $e;
        }
        return $data;
    }

    /** Public URL of a file in a public Storage bucket */
    public static function publicFileUrl(string $bucket, string $path): string {
        return SUPABASE_URL . '/storage/v1/object/public/' . rawurlencode($bucket) . '/'
            . implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
