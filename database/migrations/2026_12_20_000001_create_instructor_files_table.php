<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An instructor keeps several course-detail PDFs and several certificates. The one
 * certificate each instructor had in instructors.certificate_path moves in here;
 * that column is left as it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instructor_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // document | certificate
            $table->json('title')->nullable();
            $table->string('file_path');
            $table->string('filename')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['instructor_id', 'kind']);
        });

        $now = now();
        foreach (DB::table('instructors')->whereNotNull('certificate_path')->where('certificate_path', '!=', '')->get(['id', 'certificate_path']) as $row) {
            DB::table('instructor_files')->insert([
                'instructor_id' => $row->id,
                'kind' => 'certificate',
                'file_path' => $row->certificate_path,
                'filename' => basename($row->certificate_path),
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('instructor_files');
    }
};
