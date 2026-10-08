<?php

namespace App\Services;

use App\Models\GameKickLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GameKickService
{
    private string $kickUrl;
    private string $statusUrl;
    private string $key;
    private int $timeout;
    private int $timeOffset;

    public function __construct()
    {
        $this->kickUrl = (string) (
            Setting::get('game_kick_api_url')
            ?: config('services.game_kick.url', 'http://103.206.218.156:8090/v2/kick.php')
        );
        $this->statusUrl = (string) (
            Setting::get('game_kick_status_api_url')
            ?: config('services.game_kick.status_url', 'http://103.206.218.156:8090/v2/kick_status.php')
        );
        $this->key = (string) (
            Setting::get('game_kick_key')
            ?: config('services.game_kick.key', '')
        );
        $this->timeout = (int) (
            Setting::get('game_kick_timeout')
            ?: config('services.game_kick.timeout', 30)
        );
        $this->timeOffset = (int) (
            Setting::get('game_kick_time_offset')
            ?: (config('services.game_kick.time_offset') ?? Cache::get('game_kick_time_offset', 0))
        );
    }

    /**
     * Gửi yêu cầu kick người chơi khỏi game.
     *
     * @param string $type 'account' hoặc 'role'
     * @param string $name Tên tài khoản hoặc tên nhân vật
     * @param string $by Người thực hiện
     * @param string|null $reason Lý do kick
     * @param int|null $userId ID người dùng
     * @param bool $allowRetryOnDrift Cho phép thử lại 1 lần nếu lệch giờ với GameServer
     * @return array{ok: bool, code: string, result: string, msg: string, log: GameKickLog}
     */
    public function kick(
        string $type,
        string $name,
        string $by,
        ?string $reason = '',
        ?int $userId = null,
        bool $allowRetryOnDrift = true
    ): array {
        $type = in_array($type, ['account', 'role'], true) ? $type : 'account';
        $name = trim($name);
        $by = str_replace('|', '_', trim($by ?: 'user'));
        $reason = str_replace('|', ' ', trim((string) $reason));

        if (empty($this->key)) {
            Log::warning('GameKickService: key chưa được cấu hình.');
            $kickLog = GameKickLog::create([
                'user_id' => $userId,
                'type'    => $type,
                'name'    => $name,
                'by'      => $by,
                'reason'  => $reason ?: null,
                'nonce'   => bin2hex(random_bytes(8)),
                'code'    => '2',
                'result'  => 'server_error',
                'msg'     => 'Hệ thống chưa cấu hình API Kick Game, vui lòng liên hệ quản trị.',
            ]);

            return [
                'ok'     => false,
                'code'   => '2',
                'result' => 'server_error',
                'msg'    => $kickLog->msg,
                'log'    => $kickLog,
            ];
        }

        $nonce = bin2hex(random_bytes(8));
        $ts = (string) (time() + $this->timeOffset);

        // Chuỗi ký: kick|type|name|nonce|by|reason|ts
        $signPayload = "kick|{$type}|{$name}|{$nonce}|{$by}|{$reason}|{$ts}";
        $sign = hash_hmac('sha256', $signPayload, $this->key);

        $postData = [
            'type'   => $type,
            'name'   => $name,
            'by'     => $by,
            'reason' => $reason,
            'nonce'  => $nonce,
            'ts'     => $ts,
            'sign'   => $sign,
            'wait'   => 12,
        ];

        $kickLog = GameKickLog::create([
            'user_id' => $userId,
            'type'    => $type,
            'name'    => $name,
            'by'      => $by,
            'reason'  => $reason ?: null,
            'nonce'   => $nonce,
            'code'    => '0',
            'result'  => 'pending',
            'msg'     => 'Đang gửi lệnh giải kẹt tới máy chủ...',
        ]);

        try {
            $response = Http::timeout($this->timeout)
                ->asForm()
                ->post($this->kickUrl, $postData);

            $data = $response->json();

            if (!is_array($data)) {
                $rawBody = $response->body();
                Log::warning('GameKick API non-json response', ['status' => $response->status(), 'body' => $rawBody]);

                $kickLog->update([
                    'code'         => '2',
                    'result'       => 'server_error',
                    'msg'          => 'Máy chủ game phản hồi không hợp lệ.',
                    'raw_response' => ['raw_body' => $rawBody],
                ]);

                return [
                    'ok'     => false,
                    'code'   => '2',
                    'result' => 'server_error',
                    'msg'    => $kickLog->msg,
                    'log'    => $kickLog->fresh(),
                ];
            }

            $code   = (string) ($data['code'] ?? '2');
            $result = (string) ($data['result'] ?? 'unknown');
            $msg    = (string) ($data['msg'] ?? 'Không có thông báo');

            // Tự động đồng bộ giờ nếu phát hiện lệch timestamp với GameServer
            if ($code === '2' && $allowRetryOnDrift && preg_match('/giờ máy chủ:\s*(\d+)/i', $msg, $matches)) {
                $serverTs = (int) $matches[1];
                $newOffset = $serverTs - time();
                Cache::put('game_kick_time_offset', $newOffset, now()->addDays(7));
                $this->timeOffset = $newOffset;
                Log::info("GameKickService: Đã tự động đồng bộ độ lệch thời gian với GameServer: {$newOffset}s (giờ máy chủ: {$serverTs})");

                $kickLog->update([
                    'note' => "Tự động đồng bộ giờ (lệch {$newOffset}s) và gửi lại...",
                    'raw_response' => $data,
                ]);

                // Thử lại ngay lập tức với timestamp đã bù độ lệch
                return $this->kick($type, $name, $by, $reason, $userId, false);
            }

            $kickLog->update([
                'api_id'       => isset($data['id']) ? (int) $data['id'] : null,
                'code'         => $code,
                'result'       => $result,
                'msg'          => $msg,
                'gs_id'        => isset($data['gs_id']) ? (int) $data['gs_id'] : null,
                'role_name'    => $data['role_name'] ?? null,
                'note'         => $data['note'] ?? null,
                'target'       => $data['target'] ?? null,
                'reused'       => !empty($data['reused']),
                'raw_response' => $data,
            ]);

            if ($code === '0' && !empty($data['id'])) {
                return $this->resolvePendingStatus($kickLog);
            }

            $userMessage = $this->formatUserMessage($code, $result, $msg);

            return [
                'ok'     => $code === '1',
                'code'   => $code,
                'result' => $result,
                'msg'    => $userMessage,
                'log'    => $kickLog->fresh(),
            ];

        } catch (\Throwable $e) {
            Log::error('GameKick API Exception: ' . $e->getMessage(), ['payload' => $postData]);

            $kickLog->update([
                'code'         => '2',
                'result'       => 'server_error',
                'msg'          => 'Không thể kết nối máy chủ API game: ' . $e->getMessage(),
                'raw_response' => ['error' => $e->getMessage()],
            ]);

            return [
                'ok'     => false,
                'code'   => '2',
                'result' => 'server_error',
                'msg'    => 'Không thể kết nối tới máy chủ game, vui lòng thử lại sau.',
                'log'    => $kickLog->fresh(),
            ];
        }
    }

    /**
     * Tra cứu trạng thái lệnh đang chờ (code = "0") qua kick_status.php
     *
     * @param GameKickLog $kickLog
     * @param int $wait Thời gian chờ (giây, tối đa 15s)
     * @return array{ok: bool, code: string, result: string, msg: string, log: GameKickLog}
     */
    public function resolvePendingStatus(GameKickLog $kickLog, int $wait = 5): array
    {
        if (empty($kickLog->api_id)) {
            return [
                'ok'     => false,
                'code'   => '0',
                'result' => 'pending',
                'msg'    => 'Lệnh đang được GameServer xử lý, vui lòng kiểm tra lại sau.',
                'log'    => $kickLog,
            ];
        }

        $id = (string) $kickLog->api_id;
        $ts = (string) (time() + $this->timeOffset);
        $signPayload = "status|{$id}|{$ts}";
        $sign = hash_hmac('sha256', $signPayload, $this->key);

        $postData = [
            'id'   => $id,
            'ts'   => $ts,
            'sign' => $sign,
            'wait' => min(15, max(0, $wait)),
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->asForm()
                ->post($this->statusUrl, $postData);

            $data = $response->json();

            if (!is_array($data)) {
                return [
                    'ok'     => false,
                    'code'   => '2',
                    'result' => 'server_error',
                    'msg'    => 'Máy chủ trả về kết quả không hợp lệ.',
                    'log'    => $kickLog,
                ];
            }

            $code   = (string) ($data['code'] ?? '2');
            $result = (string) ($data['result'] ?? 'unknown');
            $msg    = (string) ($data['msg'] ?? 'Không có thông báo');

            $kickLog->update([
                'code'         => $code,
                'result'       => $result,
                'msg'          => $msg,
                'gs_id'        => isset($data['gs_id']) ? (int) $data['gs_id'] : $kickLog->gs_id,
                'role_name'    => $data['role_name'] ?? $kickLog->role_name,
                'note'         => $data['note'] ?? $kickLog->note,
                'target'       => $data['target'] ?? $kickLog->target,
                'raw_response' => $data,
            ]);

            return [
                'ok'     => $code === '1',
                'code'   => $code,
                'result' => $result,
                'msg'    => $this->formatUserMessage($code, $result, $msg),
                'log'    => $kickLog->fresh(),
            ];

        } catch (\Throwable $e) {
            Log::warning('GameKick checkStatus Exception: ' . $e->getMessage());

            return [
                'ok'     => false,
                'code'   => '0',
                'result' => 'pending',
                'msg'    => 'Lệnh đang được GameServer xử lý, vui lòng tải lại trang sau ít giây.',
                'log'    => $kickLog,
            ];
        }
    }

    /**
     * Định dạng thông điệp thân thiện cho người chơi.
     */
    private function formatUserMessage(string $code, string $result, string $rawMsg): string
    {
        if ($code === '1') {
            return 'Giải kẹt thành công! Nhân vật đã được ngắt kết nối khỏi game. Bạn có thể đăng nhập lại ngay.';
        }

        if ($code === '0') {
            return 'Yêu cầu đang được GameServer xử lý. Vui lòng kiểm tra lại sau ít giây.';
        }

        return match ($result) {
            'not_online'    => 'Tài khoản hiện không trực tuyến hoặc đã rời game.',
            'gs_error'      => 'Máy chủ game đang bận hoặc phản hồi chậm, vui lòng thử lại sau ít giây.',
            'rate_limited'  => 'Thao tác quá nhanh! Vui lòng chờ 10 giây trước khi thử lại.',
            'bad_request'   => 'Dữ liệu yêu cầu không hợp lệ.',
            'bad_sign'      => 'Xác thực bảo mật máy chủ không thành công, vui lòng thử lại.',
            'server_error'  => 'Máy chủ game đang bảo trì hoặc gặp sự cố xử lý.',
            default         => $rawMsg ?: 'Giải kẹt không thành công, vui lòng thử lại.',
        };
    }
}
