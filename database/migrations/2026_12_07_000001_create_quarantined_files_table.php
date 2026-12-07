<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quarantined_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('threat_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // aktor yang mengkarantina
            $table->string('original_path', 500);   // path relatif terhadap scan_path website
            $table->string('quarantine_path', 500); // lokasi file di area karantina (storage/app/quarantine)
            $table->string('file_hash', 64)->nullable(); // sha256 saat dikarantina
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('severity', 20)->default('medium'); // severity ancaman terkait
            $table->string('reason', 255)->nullable();  // alasan karantina (threat type / signature)
            $table->text('note')->nullable();           // catatan opsional dari operator
            $table->string('status', 20)->default('quarantined'); // quarantined|restored|deleted
            $table->timestamp('quarantined_at')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();

            $table->index(['website_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quarantined_files');
    }
};
