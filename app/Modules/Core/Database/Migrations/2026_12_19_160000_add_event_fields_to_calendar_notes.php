<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_notes', function (Blueprint $table): void {
            $table->string('type', 20)->default('other')->after('date');
            $table->string('color', 20)->default('#7c3aed')->after('body');
            $table->string('recurrence_unit', 20)->nullable()->after('color');
            $table->unsignedSmallInteger('recurrence_interval')->nullable()->after('recurrence_unit');
            $table->date('recurrence_until')->nullable()->after('recurrence_interval');
            $table->unsignedInteger('reminder_minutes')->nullable()->after('recurrence_until');
        });

        Schema::create('calendar_note_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('calendar_note_id')->constrained('calendar_notes')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 255);
            $table->timestamps();
        });

        Schema::create('calendar_note_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('calendar_note_id')->constrained('calendar_notes')->cascadeOnDelete();
            $table->date('occurrence_date');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['calendar_note_id', 'occurrence_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_note_reminders');
        Schema::dropIfExists('calendar_note_contacts');
        Schema::table('calendar_notes', function (Blueprint $table): void {
            $table->dropColumn([
                'type', 'color', 'recurrence_unit', 'recurrence_interval',
                'recurrence_until', 'reminder_minutes',
            ]);
        });
    }
};
