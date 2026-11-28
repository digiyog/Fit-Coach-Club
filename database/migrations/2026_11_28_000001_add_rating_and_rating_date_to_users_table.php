<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRatingAndRatingDateToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'rating')) {
                    $table->decimal('rating', 3, 1)->nullable()->after('status')->comment('Latest rating submitted by user');
                }
                if (!Schema::hasColumn('users', 'rating_date')) {
                    $table->dateTime('rating_date')->nullable()->after('rating')->comment('Date/Time when user added/updated rating');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'rating_date')) {
                    $table->dropColumn('rating_date');
                }
                if (Schema::hasColumn('users', 'rating')) {
                    $table->dropColumn('rating');
                }
            });
        }
    }
}
