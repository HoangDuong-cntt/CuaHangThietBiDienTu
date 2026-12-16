<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('social_accounts')) {
            Schema::create('social_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('provider', 32);
                $table->string('provider_id', 191);
                $table->string('provider_email')->nullable();
                $table->string('avatar', 500)->nullable();
                $table->timestamps();

                $table->unique(['provider', 'provider_id']);
                $table->unique(['user_id', 'provider']);
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'google_id')) {
            $now = now();

            DB::table('users')
                ->whereNotNull('google_id')
                ->where('google_id', '!=', '')
                ->select(['id', 'email', 'avatar', 'google_id'])
                ->orderBy('id')
                ->chunkById(200, function ($users) use ($now): void {
                    $rows = [];

                    foreach ($users as $user) {
                        $rows[] = [
                            'user_id' => $user->id,
                            'provider' => 'google',
                            'provider_id' => (string) $user->google_id,
                            'provider_email' => $user->email,
                            'avatar' => is_string($user->avatar) && str_starts_with($user->avatar, 'http')
                                ? $user->avatar
                                : null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($rows !== []) {
                        DB::table('social_accounts')->upsert(
                            $rows,
                            ['provider', 'provider_id'],
                            ['provider_email', 'avatar', 'updated_at']
                        );
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
