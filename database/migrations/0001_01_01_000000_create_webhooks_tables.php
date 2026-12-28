<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('webhook_endpoints')) {
            Schema::create('webhook_endpoints', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('url', 2048);
                $table->string('secret');
                // Daftar nama event yang di-subscribe. null/[] = semua event.
                $table->json('events')->nullable();
                $table->boolean('active')->default(true);
                $table->string('description')->nullable();
                $table->unsignedInteger('consecutive_failures')->default(0);
                $table->timestamp('disabled_at')->nullable();
                $table->timestamps();

                $table->index('active');
            });
        }

        if (! Schema::hasTable('webhook_deliveries')) {
            Schema::create('webhook_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('webhook_endpoint_id')
                    ->constrained('webhook_endpoints')
                    ->cascadeOnDelete();
                $table->uuid('uuid')->unique();
                $table->string('event');
                $table->json('payload');
                $table->string('status')->default('pending');
                $table->unsignedInteger('attempts')->default(0);
                $table->unsignedSmallInteger('response_status')->nullable();
                $table->text('response_body')->nullable();
                $table->text('error')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();

                $table->index(['event', 'status']);
                $table->index(['webhook_endpoint_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
    }
};
