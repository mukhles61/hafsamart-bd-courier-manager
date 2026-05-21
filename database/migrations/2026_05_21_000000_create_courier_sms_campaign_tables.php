<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('courier_sms_campaign_templates')) {
            Schema::create('courier_sms_campaign_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('category')->default('custom');
                $table->text('message');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('courier_sms_contacts')) {
            Schema::create('courier_sms_contacts', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone')->unique();
                $table->string('raw_phone')->nullable();
                $table->string('district')->nullable();
                $table->string('source')->default('offline');
                $table->json('tags')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('opted_out_at')->nullable();
                $table->timestamp('last_campaign_sent_at')->nullable();
                $table->timestamps();

                $table->index(['source', 'district']);
                $table->index('last_campaign_sent_at');
            });
        }

        if (! Schema::hasTable('courier_sms_contact_groups')) {
            Schema::create('courier_sms_contact_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('courier_sms_contact_group_contact')) {
            Schema::create('courier_sms_contact_group_contact', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('group_id')->constrained('courier_sms_contact_groups')->cascadeOnDelete();
                $table->foreignId('contact_id')->constrained('courier_sms_contacts')->cascadeOnDelete();
                $table->unique(['group_id', 'contact_id']);
            });
        }

        if (! Schema::hasTable('courier_sms_import_batches')) {
            Schema::create('courier_sms_import_batches', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('file_name')->nullable();
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('imported_count')->default(0);
                $table->unsignedInteger('duplicate_count')->default(0);
                $table->unsignedInteger('invalid_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('courier_sms_campaigns')) {
            Schema::create('courier_sms_campaigns', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('target_type')->default('all_customers');
                $table->json('filters_json')->nullable();
                $table->foreignId('template_id')->nullable()->constrained('courier_sms_campaign_templates')->nullOnDelete();
                $table->text('message');
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedInteger('pending_count')->default(0);
                $table->unsignedInteger('estimated_segments')->default(0);
                $table->decimal('estimated_cost', 12, 2)->nullable();
                $table->string('sending_mode')->default('safe');
                $table->unsignedSmallInteger('delay_between_sms_seconds')->default(2);
                $table->unsignedSmallInteger('batch_size')->default(20);
                $table->unsignedSmallInteger('delay_between_batches_seconds')->default(30);
                $table->unsignedSmallInteger('max_sms_per_minute')->default(30);
                $table->string('status')->default('draft');
                $table->timestamp('scheduled_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['status', 'target_type']);
                $table->index('scheduled_at');
            });
        }

        if (! Schema::hasTable('courier_sms_campaign_logs')) {
            Schema::create('courier_sms_campaign_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('campaign_id')->constrained('courier_sms_campaigns')->cascadeOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('courier_sms_contacts')->nullOnDelete();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('customer_name')->nullable();
                $table->string('phone');
                $table->text('message');
                $table->string('status')->default('pending');
                $table->unsignedBigInteger('gateway_log_id')->nullable();
                $table->json('gateway_response')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('scheduled_at')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['campaign_id', 'phone']);
                $table->index(['campaign_id', 'status']);
                $table->index('scheduled_at');
            });
        }

        if (Schema::hasTable('steadfasts_configs')) {
            Schema::table('steadfasts_configs', function (Blueprint $table): void {
                foreach ([
                    'sms_campaigns_enabled' => ['boolean', true],
                    'sms_campaign_default_shop_name' => ['string', null],
                    'sms_campaign_default_website_url' => ['string', null],
                    'sms_campaign_default_sending_mode' => ['string', 'safe'],
                    'sms_campaign_default_delay_between_sms_seconds' => ['unsignedSmallInteger', 2],
                    'sms_campaign_default_batch_size' => ['unsignedSmallInteger', 20],
                    'sms_campaign_default_delay_between_batches_seconds' => ['unsignedSmallInteger', 30],
                    'sms_campaign_default_max_sms_per_minute' => ['unsignedSmallInteger', 30],
                    'sms_campaign_respect_opt_out' => ['boolean', true],
                    'sms_campaign_enable_cost_estimate' => ['boolean', true],
                    'sms_campaign_cost_per_segment' => ['decimal', '0.50'],
                    'sms_campaign_max_recipients' => ['unsignedInteger', 5000],
                    'sms_campaign_allow_scheduled' => ['boolean', true],
                    'sms_campaign_approval_required' => ['boolean', false],
                    'sms_campaign_auto_pause_failures' => ['unsignedSmallInteger', 10],
                    'sms_campaign_allow_export' => ['boolean', true],
                ] as $column => $definition) {
                    if (Schema::hasColumn('steadfasts_configs', $column)) {
                        continue;
                    }

                    [$type, $default] = $definition;

                    if ($type === 'boolean') {
                        $table->boolean($column)->default((bool) $default)->nullable(false);
                    } elseif ($type === 'decimal') {
                        $table->decimal($column, 8, 2)->default($default);
                    } elseif ($type === 'string') {
                        $table->string($column)->nullable()->default($default);
                    } elseif ($type === 'unsignedInteger') {
                        $table->unsignedInteger($column)->default($default);
                    } else {
                        $table->unsignedSmallInteger($column)->default($default);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('steadfasts_configs')) {
            Schema::table('steadfasts_configs', function (Blueprint $table): void {
                foreach ([
                    'sms_campaigns_enabled',
                    'sms_campaign_default_shop_name',
                    'sms_campaign_default_website_url',
                    'sms_campaign_default_sending_mode',
                    'sms_campaign_default_delay_between_sms_seconds',
                    'sms_campaign_default_batch_size',
                    'sms_campaign_default_delay_between_batches_seconds',
                    'sms_campaign_default_max_sms_per_minute',
                    'sms_campaign_respect_opt_out',
                    'sms_campaign_enable_cost_estimate',
                    'sms_campaign_cost_per_segment',
                    'sms_campaign_max_recipients',
                    'sms_campaign_allow_scheduled',
                    'sms_campaign_approval_required',
                    'sms_campaign_auto_pause_failures',
                    'sms_campaign_allow_export',
                ] as $column) {
                    if (Schema::hasColumn('steadfasts_configs', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('courier_sms_campaign_logs');
        Schema::dropIfExists('courier_sms_campaigns');
        Schema::dropIfExists('courier_sms_import_batches');
        Schema::dropIfExists('courier_sms_contact_group_contact');
        Schema::dropIfExists('courier_sms_contact_groups');
        Schema::dropIfExists('courier_sms_contacts');
        Schema::dropIfExists('courier_sms_campaign_templates');
    }
};
