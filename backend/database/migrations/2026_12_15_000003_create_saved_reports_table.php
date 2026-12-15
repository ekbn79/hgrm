<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('group_by', 30);
            $table->json('filters');
            $table->boolean('is_shared')->default(false);
            $table->string('schedule', 10)->default('none'); // none|daily|weekly|monthly
            $table->json('recipients')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->index(['schedule']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
    }
};
