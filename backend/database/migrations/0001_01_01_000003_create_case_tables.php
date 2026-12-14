<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Claim / grievance / suggestion / query / compliment + sub-types (TOR b, d, g)
        Schema::create('case_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('kind', 20)->index(); // claim|grievance|suggestion|query|compliment
            $table->foreignId('parent_id')->nullable()->constrained('case_types')->nullOnDelete();
            $table->string('default_priority', 10)->default('normal');
            $table->unsignedSmallInteger('sla_days')->default(14);
            $table->boolean('is_sensitive')->default(false); // GBV / SEA: restricted + immediate alerts
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('complainants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // All personal fields optional: cases can be registered with incomplete details (TOR i)
            $table->text('first_name')->nullable();   // encrypted at rest
            $table->text('last_name')->nullable();    // encrypted at rest
            $table->text('phone')->nullable();        // encrypted at rest
            $table->string('phone_hash', 64)->nullable()->index(); // HMAC for duplicate lookup
            $table->text('national_id')->nullable();  // encrypted at rest
            $table->string('gender', 10)->nullable();
            $table->string('age_group', 20)->nullable();
            $table->boolean('has_disability')->default(false);
            $table->boolean('is_deaf')->default(false); // prefers SMS (TOR q)
            $table->boolean('is_anonymous')->default(false);
            $table->string('preferred_language', 10)->default('en');
            $table->timestamps();
        });

        Schema::create('grm_cases', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference', 30)->unique();
            $table->uuid('client_uuid')->nullable()->unique(); // idempotency key for offline/mobile submissions
            $table->foreignId('complainant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('case_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20)->index();
            $table->string('status', 30)->index();
            $table->string('priority', 10)->default('normal')->index();
            $table->string('assigned_level', 20)->default('call_centre')->index(); // call_centre|district|programme|national
            $table->string('subject', 200)->nullable();
            $table->text('description');
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('traditional_authority_id')->nullable()->constrained()->nullOnDelete();
            $table->string('group_village_head', 120)->nullable();
            $table->string('village', 120)->nullable();
            $table->string('ward', 120)->nullable();
            $table->string('catchment', 120)->nullable(); // CSE-PWP (TOR s)
            $table->string('beneficiary_ref', 60)->nullable()->index(); // ML number / form number (TOR l)
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignId('presented_by')->nullable()->constrained('users')->nullOnDelete(); // operator who gets feedback back (TOR o)
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('grm_cases')->nullOnDelete();
            $table->boolean('is_possible_duplicate')->default(false)->index(); // TOR c
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('feedback_given_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('resolution_summary')->nullable();
            $table->string('closure_reason')->nullable();
            $table->unsignedTinyInteger('satisfaction_rating')->nullable(); // 1-5 (FRQ011)
            $table->string('external_system', 30)->nullable();
            $table->string('external_ref', 80)->nullable();
            $table->timestamps();
            $table->index(['district_id', 'status']);
            $table->index(['programme_id', 'status']);
            $table->index('created_at');
            $table->index('updated_at');
        });

        // Every action, on any date, by any officer (TOR j, k; FRQ003, FRQ009)
        Schema::create('case_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grm_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->index(); // note|call|sms|visit|investigation|referral|escalation|resolution|feedback|status_change|system
            $table->text('description');
            $table->date('action_date');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->json('meta')->nullable();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('case_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grm_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 20)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 60)->index();
            $table->string('auditable_type', 100)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token')->unique();
            $table->string('platform', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['device_tokens', 'notifications', 'audit_logs', 'case_attachments', 'case_actions', 'grm_cases', 'complainants', 'case_types'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
