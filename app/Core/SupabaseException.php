<?php
/** Error from the Supabase REST API (see Supabase.php). */
class SupabaseException extends RuntimeException {
    public string $pgCode = '';
    /** true when the tables do not exist yet (database/schema.sql not run) */
    public function isMissingTable(): bool {
        return in_array($this->pgCode, ['PGRST205', '42P01'], true);
    }
}
