<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->string('position', 120);
            $table->string('organization', 120);
            $table->string('location', 120)->nullable();
            $table->date('started_on')->index();
            $table->date('ended_on')->nullable();
            $table->text('description_md')->nullable();
            $table->mediumText('description_html')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experiences');
    }
};
