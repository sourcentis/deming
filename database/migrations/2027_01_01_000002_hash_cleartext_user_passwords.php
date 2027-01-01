<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Hashes the passwords stored as received by the users API or generated
     * for the accounts of an identity provider. Passwords already hashed are kept.
     *
     * The query builder is used so that nothing is written to the audit log.
     */
    public function up(): void
    {
        DB::table('users')
            ->select('id', 'password')
            ->whereNotNull('password')
            ->where('password', '<>', '')
            ->chunkById(500, function ($users) {
                foreach ($users as $user) {
                    if (! $this->isHashed($user->password)) {
                        DB::table('users')
                            ->where('id', $user->id)
                            ->update(['password' => Hash::make($user->password)]);
                    }
                }
            });
    }

    /**
     * The cleartext values cannot be restored.
     */
    public function down(): void
    {
    }

    /**
     * PHP verifies the $2a$ and $2b$ variants of bcrypt, written by other
     * languages, but Hash::isHashed() does not recognise them.
     */
    private function isHashed(string $password): bool
    {
        return Hash::isHashed($password)
            || preg_match('#^\$2[abxy]\$\d{2}\$[./A-Za-z0-9]{53}$#D', $password) === 1;
    }
};
