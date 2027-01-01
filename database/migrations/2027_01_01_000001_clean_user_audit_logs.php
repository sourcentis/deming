<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SECRETS = ['password', 'remember_token'];

    /**
     * Removes the credentials from the user records already kept in the audit log.
     *
     * The properties are a JSON string that itself contains JSON (see Auditable and
     * the cast of AuditLog), so they are rewritten here rather than in SQL.
     */
    public function up(): void
    {
        DB::table('audit_logs')
            ->select('id', 'properties')
            ->where('subject_type', 'like', '%User')
            ->where(function ($query) {
                foreach (self::SECRETS as $secret) {
                    $query->orWhere('properties', 'like', '%' . $secret . '%');
                }
            })
            ->chunkById(500, function ($logs) {
                foreach ($logs as $log) {
                    DB::table('audit_logs')
                        ->where('id', $log->id)
                        ->update(['properties' => $this->clean($log->properties)]);
                }
            });
    }

    /**
     * The removed values cannot be restored.
     */
    public function down(): void
    {
    }

    private function clean(string $properties): string
    {
        $decoded = json_decode($properties);
        $nested = is_string($decoded);
        $record = $nested ? json_decode($decoded) : $decoded;

        // Unreadable record: drop it rather than risk keeping a hash
        if (! is_object($record)) {
            return json_encode('{}');
        }

        foreach (self::SECRETS as $secret) {
            unset($record->{$secret});
        }

        $json = json_encode($record);

        return $nested ? json_encode($json) : $json;
    }
};
