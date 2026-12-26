<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 64)->unique()->after('name');
            $table->foreignId('role_id')->after('id')->constrained('roles');
            $table->boolean('is_active')->default(true)->after('password');
            $table->softDeletes();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_code', 32)->unique();
            $table->foreignId('department_id')->constrained();
            $table->foreignId('position_id')->constrained();
            $table->foreignId('primary_office_location_id')->nullable()->constrained('office_locations')->nullOnDelete();
            $table->string('phone', 32)->nullable();
            $table->date('hired_on')->nullable();
            $table->string('photo_path', 512)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['department_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'is_active', 'deleted_at']);
        });
    }
};
