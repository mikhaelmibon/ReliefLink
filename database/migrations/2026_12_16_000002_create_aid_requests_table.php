<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aid_requests', function (Blueprint $table) {
            $table->id('request_id');
            $table->foreignId('requester_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories', 'category_id')->restrictOnDelete();
            $table->string('title', 150);
            $table->integer('quantity');
            $table->enum('urgency_level', ['low', 'medium', 'high', 'critical']);
            $table->text('location');
            $table->enum('request_status', ['OPEN', 'COMMITTED', 'FULFILLED', 'WITHDRAWN', 'REMOVED'])->default('OPEN');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE aid_requests ADD CONSTRAINT aid_requests_quantity_positive CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('aid_requests');
    }
};
