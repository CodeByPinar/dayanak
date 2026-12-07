<?php
declare(strict_types=1);

namespace Dayanak;

/** Kullanıcı hesapları ve parola belirleme bağlantıları. Parola asla e-postayla gönderilmez. */
final class Users
{
    public const INVITE_DAYS = 7;

    /** Tek kullanımlık parola belirleme bağlantısı üretir; belirteci döndürür (yalnızca özeti saklanır). */
    public static function invite(int $userId): string
    {
        $token = bin2hex(random_bytes(24));
        Db::exec('UPDATE invites SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]); // eskileri geçersiz kıl
        Db::insert('INSERT INTO invites (user_id, token_hash, expires_at, created_by) VALUES (?, ?, NOW() + INTERVAL ' . self::INVITE_DAYS . ' DAY, ?)',
            [$userId, hash('sha256', $token), Auth::id()]);
        Audit::log('user.invite', 'user', (string) $userId);
        return $token;
    }

    /** Geçerli bağlantının kullanıcısı; yoksa null. */
    public static function inviteUser(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }
        return Db::one(
            'SELECT u.id, u.name, u.email, i.id AS invite_id FROM invites i JOIN users u ON u.id = i.user_id
              WHERE i.token_hash = ? AND i.used_at IS NULL AND i.expires_at > NOW() AND u.is_active = 1 AND u.auth_source = \'local\'',
            [hash('sha256', $token)]);
    }

    public static function acceptInvite(string $token, string $pass, string $confirm): array
    {
        $u = self::inviteUser($token) ?? throw new \DomainException('Bağlantının süresi dolmuş ya da daha önce kullanılmış. Yöneticinizden yeni bağlantı isteyin.');
        if (mb_strlen($pass) < 12) {
            throw new \DomainException('Parola en az 12 karakter olmalı.');
        }
        if ($pass !== $confirm) {
            throw new \DomainException('Parolalar eşleşmiyor.');
        }
        Db::tx(static function () use ($u, $pass) {
            Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            Db::exec('UPDATE invites SET used_at = NOW() WHERE id = ?', [$u['invite_id']]);
        });
        Audit::log('user.invite_accepted', 'user', (string) $u['id']);
        return $u;
    }

    public static function inviteUrl(string $token): string
    {
        return rtrim((string) Config::get('base_url', ''), '/') . '/set-password/' . $token;
    }
}
