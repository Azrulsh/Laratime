<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddRecordOwners extends Migration
{
    public function up()
    {
        foreach (['projects', 'time_entries'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->integer('user_id')->unsigned()->nullable()->index();
                $table->foreign('user_id')->references('id')->on('users');
            });
        }
    }

    public function down()
    {
        foreach (['time_entries', 'projects'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
}
