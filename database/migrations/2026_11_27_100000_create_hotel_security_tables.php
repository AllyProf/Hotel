<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_security_personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('security_role', 32);
            $table->string('status', 24)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hotel_id', 'user_id'], 'hsec_personnel_hotel_user_uq');
            $table->index(['hotel_id', 'security_role', 'status'], 'hsec_personnel_role_status_idx');
        });

        Schema::create('hotel_security_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('name', 120);
            $table->string('device_type', 32);
            $table->string('provider', 48);
            $table->string('integration_mode', 24);
            $table->string('location', 160)->nullable();
            $table->string('serial_number', 120)->nullable();
            $table->string('connection_status', 24)->default('unknown');
            $table->timestamp('last_seen_at')->nullable();
            $table->json('configuration')->nullable();
            $table->string('webhook_token_hash', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hotel_id', 'device_type', 'connection_status'], 'hsec_devices_type_status_idx');
            $table->unique(['hotel_id', 'serial_number'], 'hsec_devices_serial_uq');
        });

        Schema::create('hotel_security_device_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('hotel_security_devices')->cascadeOnDelete();
            $table->string('external_event_id', 120)->nullable();
            $table->string('event_type', 48);
            $table->string('message', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->unique(['device_id', 'external_event_id'], 'hsec_device_events_ext_uq');
            $table->index(['hotel_id', 'occurred_at'], 'hsec_device_events_occurred_idx');
        });

        Schema::create('hotel_security_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_code', 32);
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('email')->nullable();
            $table->string('company', 120)->nullable();
            $table->string('host_name', 160);
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('purpose', 255);
            $table->string('identity_type', 32)->nullable();
            $table->string('identity_reference', 120)->nullable();
            $table->string('badge_number', 64)->nullable();
            $table->string('status', 24)->default('inside');
            $table->timestamp('checked_in_at');
            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'visitor_code'], 'hsec_visitors_code_uq');
            $table->unique(['hotel_id', 'badge_number'], 'hsec_visitors_badge_uq');
            $table->index(['hotel_id', 'status', 'checked_in_at'], 'hsec_visitors_status_idx');
        });

        Schema::create('hotel_security_access_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('hotel_security_personnel')->cascadeOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained('hotel_security_visitors')->cascadeOnDelete();
            $table->string('credential_hash', 64);
            $table->string('credential_last4', 8);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->string('status', 24)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hotel_id', 'credential_hash'], 'hsec_access_cred_tenant_hash_uq');
            $table->index(['hotel_id', 'status', 'valid_until'], 'hsec_access_cred_status_idx');
        });

        Schema::create('hotel_security_access_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('hotel_security_devices')->nullOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('hotel_security_personnel')->nullOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained('hotel_security_visitors')->nullOnDelete();
            $table->string('credential_last4', 8)->nullable();
            $table->string('access_point', 120);
            $table->string('event_type', 24);
            $table->string('decision', 24);
            $table->string('detail', 255)->nullable();
            $table->timestamp('occurred_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hotel_id', 'occurred_at'], 'hsec_access_event_occurred_idx');
            $table->index(['hotel_id', 'decision', 'occurred_at'], 'hsec_access_event_decision_idx');
        });

        Schema::create('hotel_security_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('hotel_security_personnel')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->string('status', 24)->default('scheduled');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hotel_id', 'starts_at', 'status'], 'hsec_shifts_schedule_idx');
            $table->index(['personnel_id', 'starts_at'], 'hsec_shifts_personnel_idx');
        });

        Schema::create('hotel_security_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('name', 120);
            $table->string('location', 160);
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hotel_id', 'is_active'], 'hsec_checkpoints_active_idx');
        });

        Schema::create('hotel_security_patrols', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('reference_no', 32);
            $table->string('name', 120);
            $table->foreignId('assigned_personnel_id')->constrained('hotel_security_personnel')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 24)->default('scheduled');
            $table->text('notes')->nullable();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hotel_id', 'reference_no'], 'hsec_patrols_ref_uq');
            $table->index(['hotel_id', 'status', 'starts_at'], 'hsec_patrols_status_idx');
            $table->index(['assigned_personnel_id', 'starts_at'], 'hsec_patrols_assignee_idx');
        });

        Schema::create('hotel_security_patrol_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patrol_id')->constrained('hotel_security_patrols')->cascadeOnDelete();
            $table->foreignId('checkpoint_id')->constrained('hotel_security_checkpoints')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->unsignedSmallInteger('offset_minutes')->default(0);
            $table->unsignedSmallInteger('grace_minutes')->default(5);
            $table->timestamps();

            $table->unique(['patrol_id', 'checkpoint_id'], 'hsec_patrol_checkpoint_pair_uq');
            $table->unique(['patrol_id', 'sequence'], 'hsec_patrol_checkpoint_sequence_uq');
            $table->index(['hotel_id', 'patrol_id'], 'hsec_patrol_cp_hotel_idx');
        });

        Schema::create('hotel_security_checkpoint_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patrol_id')->constrained('hotel_security_patrols')->cascadeOnDelete();
            $table->foreignId('checkpoint_id')->constrained('hotel_security_checkpoints')->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('hotel_security_personnel')->cascadeOnDelete();
            $table->foreignId('scanned_by')->constrained('users')->cascadeOnDelete();
            $table->string('verification_method', 16)->default('qr');
            $table->timestamp('scanned_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['patrol_id', 'checkpoint_id'], 'hsec_visit_patrol_checkpoint_uq');
            $table->index(['hotel_id', 'scanned_at'], 'hsec_visits_scanned_idx');
        });

        Schema::create('hotel_security_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('incident_no', 32);
            $table->string('incident_type', 48);
            $table->string('severity', 16)->default('medium');
            $table->string('status', 24)->default('open');
            $table->string('title', 160);
            $table->text('description');
            $table->string('location', 160);
            $table->timestamp('occurred_at');
            $table->timestamp('reported_at');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_personnel_id')->nullable()->constrained('hotel_security_personnel')->nullOnDelete();
            $table->foreignId('source_device_id')->nullable()->constrained('hotel_security_devices')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'incident_no'], 'hsec_incidents_no_uq');
            $table->index(['hotel_id', 'status', 'severity'], 'hsec_incidents_status_idx');
            $table->index(['hotel_id', 'occurred_at'], 'hsec_incidents_occurred_idx');
        });

        Schema::create('hotel_security_incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('hotel_security_incidents')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->text('body');
            $table->timestamps();

            $table->index(['hotel_id', 'incident_id', 'created_at'], 'hsec_incident_update_timeline_idx');
        });

        Schema::create('hotel_security_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('incident_id')->constrained('hotel_security_incidents')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('storage_path', 512);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->timestamps();

            $table->index(['hotel_id', 'incident_id'], 'hsec_evidence_incident_idx');
        });

        Schema::create('hotel_security_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->string('alert_key', 160)->nullable();
            $table->string('alert_type', 48);
            $table->string('severity', 16)->default('medium');
            $table->string('status', 24)->default('open');
            $table->string('title', 160);
            $table->text('message');
            $table->foreignId('device_id')->nullable()->constrained('hotel_security_devices')->nullOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('hotel_security_incidents')->nullOnDelete();
            $table->foreignId('patrol_id')->nullable()->constrained('hotel_security_patrols')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'alert_key'], 'hsec_alerts_key_uq');
            $table->index(['hotel_id', 'status', 'severity'], 'hsec_alerts_status_idx');
            $table->index(['hotel_id', 'occurred_at'], 'hsec_alerts_occurred_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_security_alerts');
        Schema::dropIfExists('hotel_security_evidence');
        Schema::dropIfExists('hotel_security_incident_updates');
        Schema::dropIfExists('hotel_security_incidents');
        Schema::dropIfExists('hotel_security_checkpoint_visits');
        Schema::dropIfExists('hotel_security_patrol_checkpoints');
        Schema::dropIfExists('hotel_security_patrols');
        Schema::dropIfExists('hotel_security_checkpoints');
        Schema::dropIfExists('hotel_security_shifts');
        Schema::dropIfExists('hotel_security_access_events');
        Schema::dropIfExists('hotel_security_access_credentials');
        Schema::dropIfExists('hotel_security_visitors');
        Schema::dropIfExists('hotel_security_device_events');
        Schema::dropIfExists('hotel_security_devices');
        Schema::dropIfExists('hotel_security_personnel');
    }
};
