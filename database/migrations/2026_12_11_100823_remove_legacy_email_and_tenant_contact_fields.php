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
        $usersWithoutPhoneOrPin = DB::table('users')
            ->whereNull('phone_number')
            ->orWhere('phone_number', '')
            ->orWhereNull('pin')
            ->orWhere('pin', '')
            ->exists();

        if ($usersWithoutPhoneOrPin) {
            throw new RuntimeException('Assign every existing user a phone number and PIN before removing legacy login fields.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->dropColumn(['email', 'email_verified_at', 'password']);
        });

        Schema::dropIfExists('password_reset_tokens');

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'emergency_contact_name',
                'emergency_contact_phone',
                'notes',
            ]);
        });
    }

    /**
     * Recreate the legacy columns without restoring the removed data.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('name');
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('password')->nullable()->after('email_verified_at');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            $table->string('emergency_contact_name')->nullable()->after('national_id_or_ref');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->text('notes')->nullable()->after('emergency_contact_phone');
        });
    }
};
