<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mixpost_user_two_factor_auth')) {
            Schema::create('mixpost_user_two_factor_auth', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('user_id')->unsigned()->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->text('secret_key');
                $table->text('recovery_codes');
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamps();
            });
        }
    }
};
