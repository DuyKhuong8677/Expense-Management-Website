<?php
namespace App\Core;

/**
 * Đăng nhập bằng Google theo chuẩn OAuth 2.0 (luồng "authorization code"), không dùng thư viện ngoài.
 *
 * Cấu hình trong config/config.php:
 *   'oauth' => [
 *       'google' => ['client_id' => '...', 'client_secret' => '...'],
 *   ]
 * Địa chỉ chuyển hướng (redirect URI) phải đăng ký đúng như hàm redirectUri() trả về, xem docs/HUONG-DAN-CHAY.md.
 * Địa chỉ các máy chủ của Google có thể ghi đè bằng khóa 'endpoints' (chỉ dùng khi chạy thử với máy chủ giả).
 */
class OAuth
{
    public const PROVIDERS = ['google' => 'Google'];

    private const DEFAULTS = [
        'google' => [
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token'     => 'https://oauth2.googleapis.com/token',
            'userinfo'  => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope'     => 'openid email profile',
        ],
    ];

    /** Cấu hình của một nhà cung cấp: id ứng dụng, khóa bí mật và các địa chỉ máy chủ */
    private static function settings(string $provider): array
    {
        $cfg = config('oauth.' . $provider, []);
        return [
            'id'     => trim((string)($cfg['client_id'] ?? '')),
            'secret' => trim((string)($cfg['client_secret'] ?? '')),
        ] + array_merge(self::DEFAULTS[$provider], (array)($cfg['endpoints'] ?? []));
    }

    public static function isConfigured(string $provider): bool
    {
        if (!isset(self::PROVIDERS[$provider])) {
            return false;
        }
        $s = self::settings($provider);
        return $s['id'] !== '' && $s['secret'] !== '';
    }

    /** Nhà cung cấp hiện nút đăng nhập: đã cấu hình, hoặc đang bật debug (để thấy nút khi demo, bấm vào sẽ có hướng dẫn cấu hình) */
    public static function visibleProviders(): array
    {
        $debug = !empty(config('app.debug'));
        return array_filter(self::PROVIDERS, fn ($label, $p) => self::isConfigured($p) || $debug, ARRAY_FILTER_USE_BOTH);
    }

    /** Địa chỉ Google sẽ chuyển người dùng về sau khi đồng ý, phải trùng với địa chỉ đã đăng ký */
    public static function redirectUri(string $provider): string
    {
        return absolute_url('dang-nhap/' . $provider . '/callback');
    }

    /** Địa chỉ trang đồng ý của Google, kèm state chống giả mạo yêu cầu (CSRF) */
    public static function authorizeUrl(string $provider, string $state): string
    {
        $s = self::settings($provider);
        $params = [
            'client_id'     => $s['id'],
            'redirect_uri'  => self::redirectUri($provider),
            'response_type' => 'code',
            'scope'         => $s['scope'],
            'state'         => $state,
            'prompt'        => 'select_account', // luôn cho chọn tài khoản Google
        ];
        return $s['authorize'] . (str_contains($s['authorize'], '?') ? '&' : '?') . http_build_query($params);
    }

    /**
     * Đổi mã (code) lấy thông tin người dùng. Trả về:
     *   ['id' => ..., 'name' => ..., 'email' => ... hoặc null, 'email_verified' => bool]
     * Lỗi mạng hoặc phản hồi sai thì ném RuntimeException (thông điệp chỉ để ghi log, không hiện cho người dùng).
     */
    public static function fetchProfile(string $provider, string $code): array
    {
        $s = self::settings($provider);

        $token = self::http('POST', $s['token'], [
            'client_id'     => $s['id'],
            'client_secret' => $s['secret'],
            'code'          => $code,
            'redirect_uri'  => self::redirectUri($provider),
            'grant_type'    => 'authorization_code',
        ]);
        $accessToken = (string)($token['access_token'] ?? '');
        if ($accessToken === '') {
            throw new \RuntimeException('Không nhận được access_token từ ' . $provider);
        }

        $info = self::http('GET', $s['userinfo'], [], ['Authorization: Bearer ' . $accessToken]);
        $id = (string)($info['sub'] ?? '');
        $verified = filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($id === '') {
            throw new \RuntimeException('Phản hồi từ ' . $provider . ' thiếu id người dùng');
        }

        $email = isset($info['email']) && filter_var($info['email'], FILTER_VALIDATE_EMAIL) ? mb_strtolower($info['email']) : null;
        $name = trim((string)($info['name'] ?? ''));
        return [
            'id'             => $id,
            'name'           => $name !== '' ? mb_substr($name, 0, 100) : ($email ?? 'Người dùng ' . self::PROVIDERS[$provider]),
            'email'          => $email,
            'email_verified' => $verified && $email !== null,
        ];
    }

    /** Gọi HTTP (cURL nếu có, không thì stream của PHP; luôn kiểm tra chứng chỉ SSL), trả về mảng đã giải mã từ JSON */
    private static function http(string $method, string $url, array $params = [], array $headers = []): array
    {
        if ($method === 'GET' && $params) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
        }
        $headers = array_merge(['Accept: application/json'], $headers);

        // XAMPP trên Windows hay không nạp được curl trong Apache (lệch phiên bản DLL), khi đó dùng stream của PHP
        [$status, $body, $error] = function_exists('curl_init')
            ? self::sendWithCurl($method, $url, $params, $headers)
            : self::sendWithStream($method, $url, $params, $headers);

        if ($body === false) {
            throw new \RuntimeException('Lỗi kết nối tới ' . parse_url($url, PHP_URL_HOST) . ': ' . $error);
        }
        $data = json_decode((string)$body, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            throw new \RuntimeException('Phản hồi không hợp lệ (' . $status . ') từ ' . parse_url($url, PHP_URL_HOST));
        }
        return $data;
    }

    /** @return array{0:int,1:string|false,2:string} mã HTTP, nội dung, lỗi */
    private static function sendWithCurl(string $method, string $url, array $params, array $headers): array
    {
        $ch = curl_init();
        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        return [$status, $body, $error];
    }

    /** @return array{0:int,1:string|false,2:string} mã HTTP, nội dung, lỗi */
    private static function sendWithStream(string $method, string $url, array $params, array $headers): array
    {
        $http = [
            'method'        => $method,
            'timeout'       => 15,
            'ignore_errors' => true, // vẫn đọc nội dung khi mã 4xx/5xx
        ];
        if ($method !== 'GET') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $http['content'] = http_build_query($params);
        }
        $http['header'] = implode("\r\n", $headers);
        $context = stream_context_create([
            'http' => $http,
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $error = '';
        set_error_handler(static function (int $no, string $message) use (&$error): bool {
            $error = $message;
            return true;
        });
        try {
            $body = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int)$m[1]; // lấy dòng trạng thái cuối cùng (sau chuyển hướng)
            }
        }
        return [$status, $body, $error];
    }
}
