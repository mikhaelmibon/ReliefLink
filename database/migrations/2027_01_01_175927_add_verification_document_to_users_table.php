<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Optional supporting document uploaded by providers at
            // registration (SSM certificate, NGO letterhead, ...) which the
            // administrator reviews before approving the account (FR9).
            $table->string('verification_document', 255)->nullable()->after('account_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('verification_document');
        });
    }
};
