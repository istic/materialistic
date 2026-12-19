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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->string('site', 63)->nullable();
            $table->double('target')->nullable();
            $table->double('pledged')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('status', 15)->nullable()->index();
            $table->string('creator')->nullable();
            $table->string('category', 63)->nullable();
            $table->string('photo')->nullable();
            $table->string('country', 2)->nullable();
            $table->unsignedInteger('backer_count')->nullable();
            $table->dateTime('date_start')->nullable();
            $table->dateTime('date_end')->nullable();
            $table->dateTime('date_checked')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
