<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            // Intentional delete rule: RESTRICT. An event that already has
            // registrations cannot be deleted, so no registration is ever
            // orphaned and attendance history is kept. Organizers cancel
            // such events instead.
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 100);
            $table->string('email', 255);
            $table->string('attendance_mode', 20);
            $table->timestamps();

            // One registration per email per event.
            $table->unique(['event_id', 'email'], 'registrations_event_email_unique');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
