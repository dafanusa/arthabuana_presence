<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('employee_code', 32);
            $table->string('username', 64);
            $table->string('email');
            $table->string('password')->nullable();
            $table->string('phone', 32)->nullable();
            $table->date('hired_on')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('employee_code');
            $table->index('username');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_registration_requests');
    }
};
