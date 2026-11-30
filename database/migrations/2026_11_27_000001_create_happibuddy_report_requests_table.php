<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // An admin asking a psychologist to write and submit a HappiBUDDY monthly report for a user.
        Schema::create('happibuddy_report_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('psychologist_id')->index();
            $table->unsignedBigInteger('requested_by_admin_id')->nullable();
            $table->text('note')->nullable()->comment('Optional message from the admin to the psychologist');
            $table->unsignedBigInteger('report_id')->nullable()->comment('happibuddy_monthy_reports.id the psychologist submitted for this request');
            $table->timestamp('submitted_at')->nullable()->comment('null = still waiting for the psychologist');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('happibuddy_report_requests');
    }
};
