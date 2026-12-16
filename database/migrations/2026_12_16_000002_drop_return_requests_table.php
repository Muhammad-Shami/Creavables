<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Returns are not offered for cakes, so the table created by an earlier version is removed.
    public function up(): void
    {
        Schema::dropIfExists('return_requests');
    }

    public function down(): void
    {
    }
};
