<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('member')->after('email');
            });
        }

        // Jadikan user pertama (akun admin kamu) sebagai admin
        DB::table('users')->orderBy('id')->limit(1)->update(['role' => 'admin']);

        if (!Schema::hasColumn('borrowings', 'booking_code')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->string('booking_code')->nullable()->unique()->after('id');
            });

            DB::table('borrowings')->whereNull('booking_code')->get()->each(function ($row) {
                DB::table('borrowings')
                    ->where('id', $row->id)
                    ->update(['booking_code' => 'TRX-' . str_pad($row->id, 4, '0', STR_PAD_LEFT)]);
            });
        }

        if (!Schema::hasColumn('borrowings', 'user_id')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('booking_code')->constrained('users')->nullOnDelete();
            });
        }

        Schema::table('borrowings', function (Blueprint $table) {
            $table->string('status')->default('borrowed')->change();
            $table->dateTime('borrowed_at')->change();
            $table->dateTime('due_date')->change();
            $table->dateTime('returned_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('borrowings', 'user_id')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('borrowings', 'booking_code')) {
            Schema::table('borrowings', function (Blueprint $table) {
                $table->dropColumn('booking_code');
            });
        }

        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};