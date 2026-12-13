<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description');
            $table->string('category', 50);
            $table->dateTime('starts_at');
            $table->string('venue', 150);
            $table->unsignedInteger('capacity');
            // Seats already taken; only changed inside the registration transaction.
            $table->unsignedInteger('registered_count')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index('category');
        });

        // MySQL 8.0.16+ enforces CHECK constraints, so the database itself
        // refuses over-booking even if application code has a bug.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE events ADD CONSTRAINT events_capacity_positive CHECK (capacity > 0)');
            DB::statement('ALTER TABLE events ADD CONSTRAINT events_registered_within_capacity CHECK (registered_count <= capacity)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
