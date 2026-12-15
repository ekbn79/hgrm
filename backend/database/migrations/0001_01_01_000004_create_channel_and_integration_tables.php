<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conversation state for USSD / WhatsApp / SMS chatbot
        Schema::create('channel_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->string('session_key', 120);
            $table->string('phone_hash', 64)->index();
            $table->text('phone'); // encrypted
            $table->string('state', 50);
            $table->json('data')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->unique(['channel', 'session_key']);
        });

        // Inbound + outbound message log (FRQ009 interaction logging)
        Schema::create('channel_messages', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20)->index();
            $table->string('direction', 3); // in|out
            $table->string('phone_hash', 64)->index();
            $table->text('phone'); // encrypted
            $table->text('body');
            $table->foreignId('grm_case_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_message_id', 120)->nullable()->unique();
            $table->string('status', 20)->default('queued');
            $table->timestamps();
        });

        // External programme MIS clients (SCTP, UBR, Mthandizi, NRIS)
        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('system', 30)->index(); // SCTP|UBR|CSEPWP|NRIS|OTHER
            $table->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key_prefix', 12)->unique();
            $table->string('key_hash', 64);
            $table->json('scopes');
            $table->string('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable(); // encrypted
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 10);
            $table->string('path');
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('duration_ms');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Transactional outbox for two-way sync (FRQ070): events are written with the case change, delivered by a worker
        Schema::create('integration_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60);
            $table->json('payload');
            $table->string('status', 15)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('available_at')->useCurrent()->index();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['integration_events', 'api_request_logs', 'api_clients', 'channel_messages', 'channel_sessions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
