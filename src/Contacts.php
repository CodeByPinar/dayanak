<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Çağrı listesi ve çağrı ağacı. Her kişiyi bir üstündeki arar; ulaşılamazsa
 * yedeği aranır. Numaralar belirli aralıklarla doğrulanmalı
 * (ayar: contact_verify_days).
 */
final class Contacts
{
    public static function get(int $id): ?array
    {
        return Db::one('SELECT * FROM contacts WHERE id = ?', [$id]);
    }

    public static function all(): array
    {
        return Db::all('SELECT c.*, k.name AS caller_name, d.name AS deputy_name FROM contacts c
                          LEFT JOIN contacts k ON k.id = c.caller_id LEFT JOIN contacts d ON d.id = c.deputy_id
                         ORDER BY FIELD(c.team, \'crisis\', \'it\', \'facility\', \'comm\', \'business\', \'external\'), c.sort, c.name');
    }

    /** Çağrı ağacı: [[kişi, derinlik], ...] — kökten başlayarak sırayla. */
    public static function tree(?array $all = null): array
    {
        $all ??= self::all();
        $children = [];
        foreach ($all as $c) {
            $children[(int) ($c['caller_id'] ?? 0)][] = $c;
        }
        $out = [];
        $walk = static function (int $parent, int $depth) use (&$walk, &$out, $children): void {
            foreach ($children[$parent] ?? [] as $c) {
                $out[] = [$c, $depth];
                if ($depth < 10) {
                    $walk((int) $c['id'], $depth + 1);
                }
            }
        };
        $walk(0, 0);
        return $out;
    }

    public static function save(?int $id, array $in): int
    {
        $name = trim((string) ($in['name'] ?? ''));
        $role = trim((string) ($in['role'] ?? ''));
        $phone = trim((string) ($in['phone'] ?? ''));
        if ($name === '' || $role === '' || $phone === '') {
            throw new \DomainException('Ad, görev ve telefon zorunlu.');
        }
        if (!preg_match('/^[0-9 +()\-]{7,40}$/', $phone)) {
            throw new \DomainException('Telefon yalnızca rakam, boşluk, +, ( ) ve - içerebilir.');
        }
        $email = str_or_null($in['email'] ?? null, 190);
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException('E-posta adresi geçersiz.');
        }
        $team = (string) ($in['team'] ?? 'business');
        $row = [
            'name' => mb_substr($name, 0, 120), 'role' => mb_substr($role, 0, 160),
            'team' => isset(Dayanak::TEAMS[$team]) ? $team : 'business',
            'phone' => $phone, 'phone_alt' => str_or_null($in['phone_alt'] ?? null, 40), 'email' => $email,
            'caller_id' => id_or_null($in['caller_id'] ?? null), 'deputy_id' => id_or_null($in['deputy_id'] ?? null),
            'sort' => ctype_digit((string) ($in['sort'] ?? '')) ? min(999, (int) $in['sort']) : 0,
        ];
        if ($id !== null && ($row['caller_id'] === $id || $row['deputy_id'] === $id)) {
            throw new \DomainException('Kişi kendisini arayamaz ya da kendisinin yedeği olamaz.');
        }
        if ($id !== null && $row['caller_id'] !== null && self::isBelow($row['caller_id'], $id)) {
            throw new \DomainException('Bu seçim çağrı ağacında döngü oluşturur: seçtiğiniz kişiyi zaten bu kişi (ya da onun aradığı biri) arıyor.');
        }
        if ($id === null) {
            $id = Db::insert('INSERT INTO contacts (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
            Audit::log('contact.create', 'contact', (string) $id, ['name' => $row['name']]);
        } else {
            $set = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($row)));
            Db::exec("UPDATE contacts SET $set WHERE id = ?", [...array_values($row), $id]);
            Audit::log('contact.update', 'contact', (string) $id, ['name' => $row['name']]);
        }
        return $id;
    }

    /** $candidate, $root'un çağrı ağacında altında mı? */
    private static function isBelow(int $candidate, int $root): bool
    {
        $seen = [];
        $cur = $candidate;
        while ($cur !== 0 && !isset($seen[$cur])) {
            if ($cur === $root) {
                return true;
            }
            $seen[$cur] = true;
            $cur = (int) Db::value('SELECT COALESCE(caller_id, 0) FROM contacts WHERE id = ?', [$cur]);
        }
        return false;
    }

    /** Numaraların doğrulandığını kaydeder (çağrı ağacı denemesi sonrası). */
    public static function verify(array $ids): int
    {
        $ids = id_list($ids);
        if (!$ids) {
            throw new \DomainException('Doğrulanan kişileri seçin.');
        }
        $n = Db::exec('UPDATE contacts SET verified_on = CURDATE() WHERE id IN (' . implode(',', $ids) . ')');
        Audit::log('contact.verify', 'contact', null, ['ids' => $ids]);
        return $n;
    }

    public static function delete(int $id): void
    {
        $c = self::get($id) ?? throw new HttpError(404);
        Db::exec('DELETE FROM contacts WHERE id = ?', [$id]);
        Audit::log('contact.delete', 'contact', (string) $id, ['name' => $c['name']]);
    }

    public static function isStale(?string $verifiedOn): bool
    {
        return $verifiedOn === null || $verifiedOn < date('Y-m-d', strtotime('-' . max(1, (int) setting('contact_verify_days', '180')) . ' days'));
    }
}
