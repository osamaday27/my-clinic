<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        Schema::table('doctors', function (Blueprint $t) {
            $t->unsignedBigInteger('specialty_id')->nullable()->index();
            $t->decimal('consultation_fee', 10, 2)->nullable();
            $t->decimal('follow_up_fee', 10, 2)->nullable();
            $t->unsignedSmallInteger('follow_up_days')->default(14);
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('category', 20)->default('procedure')->index();   // consultation | procedure | lab | radiology | session
            $t->unsignedBigInteger('clinic_id')->nullable()->index();
            $t->decimal('price', 10, 2);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::table('patients', function (Blueprint $t) {
            $t->string('blood_type', 3)->nullable();
        });

        Schema::table('vitals', function (Blueprint $t) {
            $t->unsignedSmallInteger('blood_sugar')->nullable();        // mg/dL
            $t->decimal('height', 4, 1)->nullable();                     // cm
        });

        Schema::table('medical_records', function (Blueprint $t) {
            $t->text('complaint')->nullable();      // encrypted cast
            $t->text('examination')->nullable();    // encrypted cast
        });

        Schema::table('medicines', function (Blueprint $t) {
            $t->string('default_dose', 60)->nullable();
            $t->string('default_frequency', 60)->nullable();
            $t->unsignedSmallInteger('default_days')->nullable();
        });

        Schema::create('patient_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained()->restrictOnDelete();
            $t->string('title', 150);
            $t->string('path');
            $t->string('mime', 80)->nullable();
            $t->unsignedInteger('size_kb')->default(0);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['patient_id', 'created_at']);
        });

        Schema::create('cash_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('opening_balance', 12, 2)->default(0);
            $t->decimal('expected_cash', 12, 2)->nullable();
            $t->decimal('counted_cash', 12, 2)->nullable();
            $t->decimal('difference', 12, 2)->nullable();
            $t->string('status', 10)->default('open');
            $t->string('notes')->nullable();
            $t->timestamp('opened_at')->useCurrent();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['branch_id', 'status']);
            $t->index(['opened_by', 'status']);
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('cash_shift_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 30)->index();
            $t->string('description');
            $t->decimal('amount', 12, 2);
            $t->date('spent_on')->index();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['branch_id', 'spent_on']);
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->unsignedBigInteger('cash_shift_id')->nullable()->index();
        });

        Schema::table('invoices', function (Blueprint $t) {
            $t->unsignedBigInteger('created_by')->nullable();
            $t->string('void_reason')->nullable();
            $t->timestamp('voided_at')->nullable();
            $t->unsignedBigInteger('voided_by')->nullable();
            $t->index(['branch_id', 'created_at']);
        });

        Schema::table('invoice_items', function (Blueprint $t) {
            $t->unsignedBigInteger('service_id')->nullable()->index();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::table('audit_logs', function (Blueprint $t) {
            $t->json('meta')->nullable();
            $t->index(['action', 'created_at']);
        });

        Schema::table('appointments', function (Blueprint $t) {
            $t->index('status');
            $t->index(['clinic_id', 'appointment_date']);
            $t->index(['doctor_id', 'status']);
        });

        Schema::table('lab_requests', function (Blueprint $t) {
            $t->index(['doctor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('lab_requests', fn (Blueprint $t) => $t->dropIndex(['doctor_id', 'status']));
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropIndex(['status']);
            $t->dropIndex(['clinic_id', 'appointment_date']);
            $t->dropIndex(['doctor_id', 'status']);
        });
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->dropIndex(['action', 'created_at']);
            $t->dropColumn('meta');
        });
        Schema::dropIfExists('settings');
        Schema::table('invoice_items', function (Blueprint $t) {
            $t->dropIndex(['service_id']);
            $t->dropColumn('service_id');
        });
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropIndex(['branch_id', 'created_at']);
            $t->dropColumn(['created_by', 'void_reason', 'voided_at', 'voided_by']);
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex(['cash_shift_id']);
            $t->dropColumn('cash_shift_id');
        });
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('patient_attachments');
        Schema::table('medicines', fn (Blueprint $t) => $t->dropColumn(['default_dose', 'default_frequency', 'default_days']));
        Schema::table('medical_records', fn (Blueprint $t) => $t->dropColumn(['complaint', 'examination']));
        Schema::table('vitals', fn (Blueprint $t) => $t->dropColumn(['blood_sugar', 'height']));
        Schema::table('patients', fn (Blueprint $t) => $t->dropColumn('blood_type'));
        Schema::dropIfExists('services');
        Schema::table('doctors', function (Blueprint $t) {
            $t->dropIndex(['specialty_id']);
            $t->dropColumn(['specialty_id', 'consultation_fee', 'follow_up_fee', 'follow_up_days']);
        });
        Schema::dropIfExists('specialties');
    }
};

/*
SYSTEM DESIGN:
DocDesk upgrade: specialties lookup (3NF, replaces free-text specialty), service catalogue with prices, doctor fee schedule + follow-up window,
blood type / blood sugar, structured consultation note (complaint/examination), patient attachments, treasury (cash shifts + expenses),
invoice voiding trail, key/value settings, and the missing hot-path indexes (status, clinic+date, doctor+status).

DATA STRUCTURE:
New lookup tables are cached (Cache::remember). Composite B-tree indexes serve the queue board, reports and the shift-close aggregate.
*/
