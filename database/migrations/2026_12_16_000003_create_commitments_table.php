<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commitments', function (Blueprint $table) {
            $table->id('commitment_id');
            $table->foreignId('provider_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->foreignId('request_id')->constrained('aid_requests', 'request_id')->restrictOnDelete();
            $table->enum('commitment_status', ['PENDING', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'])->default('PENDING');
            $table->timestamp('committed_at')->useCurrent();
            $table->timestamp('in_transit_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });

        // FR7: a request shall not accept a second active commitment.
        // Cancelled commitments release the request, so the index ignores them.
        DB::statement("CREATE UNIQUE INDEX commitments_one_active_per_request ON commitments (request_id) WHERE commitment_status <> 'CANCELLED'");
    }

    public function down(): void
    {
        Schema::dropIfExists('commitments');
    }
};
