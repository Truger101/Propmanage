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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number', 13)->nullable()->unique()->after('name');
            $table->string('pin')->nullable()->after('phone_number');
            $table->string('role')->default('property_administrator')->change();
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        DB::table('users')->where('role', 'manager')
            ->update(['role' => 'property_administrator']);
        DB::table('users')->where('role', 'caretaker')
            ->update(['role' => 'operations_supervisor']);
        DB::table('users')->where('role', 'viewer')
            ->update(['role' => 'stakeholder']);
        DB::table('expenses')->where('category', 'caretaker')
            ->update(['category' => 'operations_supervisor']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('role', 'property_administrator')
            ->update(['role' => 'manager']);
        DB::table('users')->where('role', 'operations_supervisor')
            ->update(['role' => 'caretaker']);
        DB::table('users')->where('role', 'stakeholder')
            ->update(['role' => 'viewer']);
        DB::table('expenses')->where('category', 'operations_supervisor')
            ->update(['category' => 'caretaker']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone_number']);
            $table->dropColumn(['phone_number', 'pin']);
            $table->enum('role', ['manager', 'caretaker', 'viewer'])
                ->default('manager')
                ->change();
        });
    }
};
