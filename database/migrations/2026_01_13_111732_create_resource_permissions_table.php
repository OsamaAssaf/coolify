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
        Schema::create('resource_permissions', function (Blueprint $table) {
            $table->id();
            $table->morphs('resource'); // resource_type, resource_id (morphs already creates index)
            $table->nullableMorphs('assignee'); // Can be User or PermissionTemplate (morphs already creates index)
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->boolean('granted')->default(true);
            $table->timestamps();
            
            // morphs() already creates indexes, so we only need the unique constraint
            $table->unique(['resource_type', 'resource_id', 'assignee_type', 'assignee_id', 'permission_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resource_permissions');
    }
};
