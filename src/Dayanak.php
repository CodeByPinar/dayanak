<?php
declare(strict_types=1);

namespace Dayanak;

/** Ortak etiketler ve küçük yardımcılar. */
final class Dayanak
{
    public const STATUSES = ['draft' => 'Taslak', 'submitted' => 'Onay bekliyor', 'approved' => 'Onaylı', 'retired' => 'Yürürlükten kalktı'];

    public const SCENARIOS = [
        'it_outage'     => 'BT kesintisi',
        'site_loss'     => 'Bina ya da yer kaybı',
        'staff_loss'    => 'Personel kaybı',
        'supplier_loss' => 'Tedarikçi kaybı',
        'cyber'         => 'Siber saldırı',
        'other'         => 'Diğer',
    ];

    public const IMPACTS = [
        'financial'   => ['Mali kayıp', 'Gelir kaybı, ceza, ek maliyet'],
        'customer'    => ['Müşteri', 'Siparişin, hizmetin aksaması, şikâyet'],
        'legal'       => ['Yasal ve sözleşme', 'Mevzuat süresi, sözleşme ihlali'],
        'reputation'  => ['İtibar', 'Basın, sosyal medya, güven kaybı'],
        'operational' => ['Operasyon', 'Diğer birimlerin işinin durması'],
    ];
    public const HORIZONS = [4 => '4 saat', 24 => '1 gün', 72 => '3 gün', 168 => '1 hafta'];
    public const SCORES = [0 => 'Yok', 1 => 'Düşük', 2 => 'Orta', 3 => 'Yüksek', 4 => 'Çok yüksek'];
    /** Bu puandan itibaren etki "kabul edilemez" sayılır (MTPD önerisi). */
    public const INTOLERABLE = 3;

    public const RESOURCE_KINDS = [
        'system'   => ['Sistem', 'Uygulama, sunucu, bağlantı'],
        'supplier' => ['Tedarikçi', 'Hizmet ya da malzeme aldığınız firma'],
        'person'   => ['Kilit kişi', 'Yerine başkası kolay geçemeyen kişi ya da görev'],
        'site'     => ['Yer', 'Ofis, depo, veri merkezi, alternatif çalışma yeri'],
        'other'    => ['Diğer', 'Ekipman, kayıt, belge'],
    ];

    public const PHASES = [
        'activate' => ['Devreye alma', 'Durumu değerlendirin, planı başlatın, ekibi toplayın.'],
        'respond'  => ['Müdahale', 'Zararı sınırlayın, kişileri ve paydaşları bilgilendirin.'],
        'recover'  => ['Kurtarma', 'Kritik süreçleri hedef sürede geri getirin.'],
        'resume'   => ['Normale dönüş', 'Olağan düzene geçin, kayıtları kapatın.'],
    ];

    public const TEAMS = ['crisis' => 'Kriz ekibi', 'it' => 'Bilgi işlem', 'facility' => 'Bina ve tesis', 'comm' => 'İletişim',
        'business' => 'Birimler', 'external' => 'Dışarıdan'];

    public const EXERCISE_KINDS = [
        'tabletop'    => ['Masa başı', 'Ekip bir senaryoyu konuşarak plan üzerinden geçer.'],
        'walkthrough' => ['Adım adım gözden geçirme', 'Her sorumlu kendi adımını yerinde gösterir.'],
        'simulation'  => ['Canlandırma', 'Senaryo gerçek zamanlı oynanır, sistemlere dokunulmaz.'],
        'full'        => ['Gerçek kurtarma testi', 'Sistem gerçekten yedekten ya da alternatif yerde ayağa kaldırılır.'],
    ];
    public const EXERCISE_STATUSES = ['planned' => 'Planlandı', 'done' => 'Yapıldı', 'cancelled' => 'İptal edildi'];
    public const RESULTS = ['pass' => 'Başarılı', 'partial' => 'Kısmen başarılı', 'fail' => 'Başarısız'];

    public const SEVERITIES = ['minor' => 'Küçük', 'major' => 'Büyük', 'crisis' => 'Kriz'];
    public const INCIDENT_STATUSES = ['open' => 'Sürüyor', 'closed' => 'Kapandı'];

    public const FINDING_SOURCES = ['exercise' => 'Tatbikat', 'incident' => 'Kesinti', 'other' => 'Diğer'];
    public const FINDING_SEVERITIES = ['low' => 'Düşük', 'medium' => 'Orta', 'high' => 'Yüksek'];
    public const FINDING_STATUSES = ['open' => 'Açık', 'done' => 'Kapandı'];

    /** RTO'ya göre öncelik: [etiket, ton]. */
    public static function tier(mixed $rto): array
    {
        if ($rto === null || $rto === '') {
            return ['Belirsiz', 'muted'];
        }
        $h = (float) $rto;
        return match (true) {
            $h <= 4  => ['Kritik', 'crit'],
            $h <= 24 => ['Yüksek', 'part'],
            $h <= 72 => ['Orta', 'low'],
            default  => ['Düşük', 'muted'],
        };
    }

    /** Etki tablosundan önerilen MTPD: etkinin ilk kez "yüksek" olduğu süre. Hiç olmuyorsa null. */
    public static function suggestedMtpd(array $impacts): ?int
    {
        foreach (array_keys(self::HORIZONS) as $h) {
            foreach (array_keys(self::IMPACTS) as $c) {
                if ((int) ($impacts[$c][$h] ?? 0) >= self::INTOLERABLE) {
                    return $h;
                }
            }
        }
        return null;
    }

    /** Formdan saat: "4", "0,5", "2.5" → 4.0 / 0.5 / 2.5; boşsa null. */
    public static function hours(?string $v, string $label): ?float
    {
        $v = str_replace(',', '.', trim((string) $v));
        if ($v === '') {
            return null;
        }
        if (!is_numeric($v) || (float) $v < 0 || (float) $v > 8760) {
            throw new \DomainException("$label için 0 ile 8760 arasında saat girin (ör. 4 ya da 0,5).");
        }
        return round((float) $v * 2) / 2; // yarım saate yuvarla
    }

    public static function norm(?string $v): string
    {
        return mb_strtolower(trim((string) $v));
    }
}
