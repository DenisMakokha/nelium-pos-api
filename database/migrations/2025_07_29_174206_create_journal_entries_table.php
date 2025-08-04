<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('entry_date');
            $table->string('reference')->nullable(); // sale_id, purchase_id, etc
            $table->text('description');
            $table->decimal('total_amount', 15, 2);
            $table->boolean('is_auto_generated')->default(false);
            $table->timestamps();
            
            $table->index(['entry_date', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
