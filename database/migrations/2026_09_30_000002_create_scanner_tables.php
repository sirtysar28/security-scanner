<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Websites yang dimonitor
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('domain');
            $table->string('scan_path')->nullable();      // path lokal untuk file scan (optional)
            $table->string('url')->nullable();            // URL publik untuk remote scan
            $table->string('frequency', 20)->default('manual'); // manual|5min|hourly|6hours|daily|weekly
            $table->boolean('enable_file_scan')->default(true);
            $table->boolean('enable_clamav')->default(true);
            $table->boolean('enable_yara')->default(true);
            $table->boolean('enable_integrity')->default(true);
            $table->boolean('enable_url_scan')->default(true);
            $table->unsignedSmallInteger('score')->nullable();
            $table->string('risk_level', 20)->nullable(); // safe|low|medium|high|critical
            $table->timestamp('last_scan_at')->nullable();
            $table->string('status', 20)->default('active'); // active|paused
            $table->timestamps();
        });

        // Satu eksekusi scanning
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();         // SCN-000001
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('scan_type', 20)->default('full'); // full|file|url
            $table->string('status', 20)->default('pending'); // pending|running|completed|failed
            $table->string('trigger', 20)->default('manual'); // manual|schedule|api
            $table->unsignedSmallInteger('score')->nullable();
            $table->string('risk_level', 20)->nullable();
            $table->json('summary')->nullable();          // counters + breakdown
            $table->json('engines')->nullable();          // engine name => ok/skipped/version
            $table->unsignedInteger('files_scanned')->default(0);
            $table->unsignedInteger('threats_found')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // File yang discan
        Schema::create('scan_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_hash', 64)->nullable();  // sha256
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 20)->default('clean'); // clean|suspicious|infected|new|modified|removed|error
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->timestamps();
        });

        // Threat / temuan
        Schema::create('threats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_file_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('website_id')->nullable();
            $table->string('engine', 30)->default('custom'); // clamav|yara|pattern|integrity|header|ssl|blacklist
            $table->string('threat_type', 60);
            $table->string('severity', 20)->default('medium'); // info|low|medium|high|critical
            $table->string('signature', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->string('match_snippet', 1000)->nullable();
            $table->string('status', 20)->default('open'); // open|acknowledged|resolved|false_positive
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // Baseline hash utk file integrity monitoring
        Schema::create('file_integrity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('hash', 64);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 20)->default('ok'); // ok|modified|new|removed
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['website_id', 'file_path']);
        });

        // Detection rules (YARA-style custom signatures, dikelola via UI)
        Schema::create('detection_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 40)->default('general'); // webshell|obfuscation|backdoor|wordpress|laravel|javascript|cryptominer|redirect|spam|general
            $table->text('patterns');                    // satu pattern per baris (regex)
            $table->string('severity', 20)->default('medium');
            $table->string('file_types', 255)->default('.php,.phtml,.inc,.js,.html');
            $table->boolean('enabled')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Log event keamanan
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('scan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event_type', 60);
            $table->string('severity', 20)->default('info');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Index
        Schema::table('scans', fn (Blueprint $t) => $t->index(['website_id', 'created_at']));
        Schema::table('threats', fn (Blueprint $t) => $t->index(['scan_id', 'severity']));
        Schema::table('security_events', fn (Blueprint $t) => $t->index('created_at'));
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('detection_rules');
        Schema::dropIfExists('file_integrity');
        Schema::dropIfExists('threats');
        Schema::dropIfExists('scan_files');
        Schema::dropIfExists('scans');
        Schema::dropIfExists('websites');
    }
};
