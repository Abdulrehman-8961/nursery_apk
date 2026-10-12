<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('incident_report_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('incident_report_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['incident_report_id', 'child_id']);
            $table->foreign('incident_report_id')->references('id')->on('incident_reports')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('incident_report_child');
    }
};

