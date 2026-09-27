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
        Schema::create('knb_exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('username', 32); // snapshot tài khoản game tại thời điểm đổi
            $table->unsignedInteger('point_amount'); // trừ từ users.xu_balance
            $table->unsignedInteger('knb_amount'); // point_amount / 10, gửi sang recharge.php
            // nullable: bản ghi được tạo trước rồi mới cập nhật txnid = "KNBEX-{id}"
            // (id chỉ có sau khi insert) — xem KnbExchangeController::exchange().
            $table->string('txnid', 64)->nullable()->unique(); // khoá idempotent, cũng là txnid gửi game
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->json('game_response')->nullable(); // payload thô từ recharge.php, phục vụ đối soát
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('status'); // dùng bởi lệnh knb:retry-pending
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knb_exchanges');
    }
};
