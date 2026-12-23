<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->string('user', 150)->nullable(); $t->string('action', 60);
            $t->text('details')->nullable(); $t->string('ip', 45)->nullable(); $t->timestamp('created_at')->index();
        });
    }
};
