<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketing_contacts')) {
            Schema::create('marketing_contacts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->nullable();
                $table->string('phone', 30)->unique();
                $table->string('email', 150)->nullable();
                $table->string('tags', 255)->nullable();
                $table->string('source', 100)->default('manual');
                $table->boolean('is_subscribed')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_contacts');
    }
};
