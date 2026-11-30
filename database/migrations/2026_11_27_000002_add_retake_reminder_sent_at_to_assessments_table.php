<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->timestamp('retake_reminder_sent_at')->nullable()->after('ended_at')
                ->comment('When the 26-week HappiLIFE retake reminder was sent for this attempt; null = not sent yet');
        });
    }

    public function down()
    {
        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('retake_reminder_sent_at');
        });
    }
};
