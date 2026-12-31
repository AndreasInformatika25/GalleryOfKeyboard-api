<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable()->after('paid_at');
            $table->timestamp('auto_complete_at')->nullable()->after('delivered_at');
            $table->timestamp('completed_at')->nullable()->after('auto_complete_at');
            $table->text('return_reason')->nullable()->after('completed_at');
            $table->timestamp('return_requested_at')->nullable()->after('return_reason');
            $table->text('return_note')->nullable()->after('return_requested_at');
            $table->timestamp('returned_at')->nullable()->after('return_note');

            $table->index(['status', 'auto_complete_at']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['status', 'auto_complete_at']);
            $table->dropColumn([
                'delivered_at',
                'auto_complete_at',
                'completed_at',
                'return_reason',
                'return_requested_at',
                'return_note',
                'returned_at',
            ]);
        });
    }
};
