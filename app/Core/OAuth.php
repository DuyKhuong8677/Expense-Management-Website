<?php
namespace App\Core;

/**
 * Đăng nhập bằng Google và Facebook theo chuẩn OAuth 2.0 (luồng "authorization code"), không dùng thư viện ngoài.
 *
 * Cấu hình trong config/config.php:
 *   'oauth' => [
 *       'google'   => ['client_id' => '...', 'client_secret' => '...'],
 *       'facebook' => ['app_id' => '...', 'app_secret' => '...'],
 *   ]
 * Địa chỉ chuyển hướng (redirect URI) phải đăng ký đúng như hàm redirectUri() trả về, xem docs/HUONG-DAN-CHAY.md.
 * Địa chỉ các máy chủ của Google/Facebook có thể ghi đè bằng khóa 'endpoints' (chỉ dùng khi chạy thử với máy chủ giả).
 */
class OAuth
{
    public const PROVIDERS = ['google' => 'Google', 'facebook' => 'Facebook'];

    private const DEFAULTS = [
        'google' => [
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token'     => 'https://oauth2.googleapis.com/token',
            'userinfo'  => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope'     => 'openid email profile',
        ],
        'facebook' => [
            'authorize' => 'https://www.facebook.com/v19.0/dialog/oauth',
            'token'     => 'https://graph.facebook.com/v19.0/oauth/access_token',
            'userinfo'  => 'https://graph.facebook.com/v19.0/me',
            'scope'     => 'email,public_profile',
        ],
    ];

    /** Cấu hình của một nhà cung cấp: id ứng dụng, khóa bí mật và các địa chỉ máy chủ */
    private static function settings(string $provider): array
    {
        $cfg = config('oauth.' . $provider, []);
        $idKey = $provider === 'google' ? 'client_id' : 'app_id';
        $secretKey = $provider === 'google' ? 'client_secret' : 'app_secret';
        return [
            'id'     => trim((string)($cfg[$idKey] ?? '')),
            'secret' => trim((string)($cfg[$secretKey] ?? '')),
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

    /** Địa chỉ Google/Facebook sẽ chuyển người dùng về sau khi đồng ý, phải trùng với địa chỉ đã đăng ký */
    public static function redirectUri(string $provider): string
    {
        return absolute_url('dang-nhap/' . $provider . '/callback');
    }

    /** Địa chỉ trang đồng ý của Google/Facebook, kèm state chống giả mạo yêu cầu (CSRF) */
    public static function authorizeUrl(string $provider, string $state): string
    {
        $s = self::settings($provider);
        $params = [
            'client_id'     => $s['id'],
            'redirect_uri'  => self::redirectUri($provider),
            'response_type' => 'code',
            'scope'         => $s['scope'],
            'state'         => $state,
        ];
        if ($provider === 'google') {
            $params['prompt'] = 'select_account'; // luôn cho chọn tài khoản Google
        }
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

        $tokenParams = [
            'client_id'     => $s['id'],
            'client_secret' => $s['secret'],
            'code'          => $code,
            'redirect_uri'  => self::redirectUri($provider),
        ];
        if ($provider === 'google') {
            $token = self::http('POST', $s['token'], $tokenParams + ['grant_type' => 'authorization_code']);
        } else {
            $token = self::http('GET', $s['token'], $tokenParams);
        }
        $accessToken = (string)($token['access_token'] ?? '');
        if ($accessToken === '') {
            throw new \RuntimeException('Không nhận được access_token từ ' . $provider);
        }

        if ($provider === 'google') {
            $info = self::http('GET', $s['userinfo'], [], ['Authorization: Bearer ' . $accessToken]);
            $id = (string)($info['sub'] ?? '');
            $verified = filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        } else {
            $info = self::http('GET', $s['userinfo'], ['fields' => 'id,name,email', 'access_token' => $accessToken]);
            $id = (string)($info['id'] ?? '');
            $verified = false; // Facebook không báo email đã xác minh hay chưa nên không tự gộp vào tài khoản có sẵn
        }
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

    /** Gọi HTTP bằng cURL (có kiểm tra chứng chỉ SSL), trả về mảng đã giải mã từ JSON */
    private static function http(string $method, string $url, array $params = [], array $headers = []): array
    {
        $ch = curl_init();
        if ($method === 'GET') {
            $url .= ($params ? (str_contains($url, '?') ? '&' : '?') . http_build_query($params) : '');
        } else {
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
            CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $headers),
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Lỗi kết nối tới ' . parse_url($url, PHP_URL_HOST) . ': ' . $error);
        }
        $data = json_decode((string)$body, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            throw new \RuntimeException('Phản hồi không hợp lệ (' . $status . ') từ ' . parse_url($url, PHP_URL_HOST));
        }
        return $data;
    }
}
