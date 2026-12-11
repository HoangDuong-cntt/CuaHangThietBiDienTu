<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('service_appointment_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('method', 24);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'method', 'starts_at']);
            $table->index(['method', 'is_active', 'starts_at']);
        });

        Schema::create('service_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_appointment_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service_type', 24);
            $table->string('service_method', 24);
            $table->string('status', 40)->default('pending_intake');
            $table->string('device_name');
            $table->string('serial_number', 100)->nullable();
            $table->string('imei', 20)->nullable();
            $table->string('customer_phone', 20);
            $table->text('description');
            $table->text('service_address')->nullable();
            $table->string('service_province', 100)->nullable();
            $table->boolean('requires_quote')->default(false);
            $table->boolean('parts_required')->default(false);
            $table->decimal('labor_amount', 15, 2)->nullable();
            $table->decimal('parts_amount', 15, 2)->nullable();
            $table->text('parts_description')->nullable();
            $table->text('parts_replaced')->nullable();
            $table->text('quote_note')->nullable();
            $table->dateTime('quote_sent_at')->nullable();
            $table->dateTime('customer_approved_at')->nullable();
            $table->dateTime('customer_rejected_at')->nullable();
            $table->text('customer_response_note')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['service_appointment_slot_id', 'status']);
            $table->index(['branch_id', 'status']);
        });

        Schema::create('service_request_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('internal_note')->nullable();
            $table->text('customer_note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['service_request_id', 'created_at']);
        });

        Schema::create('service_request_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path');
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::table('device_service_histories', function (Blueprint $table): void {
            $table->foreignId('service_request_id')
                ->nullable()
                ->unique()
                ->constrained('service_requests')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('device_service_histories', function (Blueprint $table): void {
            $table->dropUnique('device_service_histories_service_request_id_unique');
            $table->dropConstrainedForeignId('service_request_id');
        });

        Schema::dropIfExists('service_request_attachments');
        Schema::dropIfExists('service_request_histories');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('service_appointment_slots');
    }
};
