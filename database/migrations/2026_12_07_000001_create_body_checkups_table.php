<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBodyCheckupsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('body_checkups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->date('date')->index();
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('body_fat', 8, 2)->nullable();
            $table->decimal('visceral_fat', 8, 2)->nullable();
            $table->integer('body_age')->nullable();
            $table->decimal('muscle_mass', 8, 2)->nullable();
            $table->decimal('rm', 8, 2)->nullable();
            $table->decimal('bmi', 8, 2)->nullable();
            $table->decimal('hip', 8, 2)->nullable();
            $table->decimal('waist', 8, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('body_checkups');
    }
}
