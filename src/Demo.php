<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Tanıtım verisi: orta ölçekli bir gıda dağıtım şirketi. Süreçler, bağımlılıklar,
 * planlar, çağrı listesi, tatbikatlar ve kapanmış bir kesinti. Tarihler bugüne
 * göre üretilir. Yalnızca boş veritabanında çalıştırılır. Kayıtlar uygulamanın
 * kendi işlevleriyle girilir; tetikleyici kuralları demo için de geçerlidir.
 */
final class Demo
{
    private const DOMAIN = 'ornek.local';

    /** [kullanıcı adı, ad soyad, rol] */
    private const USERS = [
        ['selin.celik', 'Selin Çelik', 'admin'],
        ['zeynep.arslan', 'Zeynep Arslan', 'editor'],
        ['mehmet.kaya', 'Mehmet Kaya', 'owner'],
        ['ayse.demir', 'Ayşe Demir', 'owner'],
        ['can.yildiz', 'Can Yıldız', 'owner'],
        ['ic.denetim', 'İç Denetim', 'viewer'],
    ];

    public static function run(string $password): array
    {
        if ((int) Db::value('SELECT COUNT(*) FROM processes') > 0 || (int) Db::value('SELECT COUNT(*) FROM resources') > 0) {
            throw new \DomainException('Veritabanında kayıt var; tanıtım verisi yalnızca boş kuruluma yüklenir.');
        }
        foreach (['org_name' => 'Örnek Gıda Dağıtım A.Ş.', 'setup_done' => '1'] as $k => $v) {
            Db::exec('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
        }
        settings_reset();

        $u = [];
        foreach (self::USERS as [$un, $name, $role]) {
            $u[$un] = self::user($un . '@' . self::DOMAIN, $name, $role, $password);
        }
        $uid = static fn (string $un) => $u[$un]['id'];
        Auth::actAs($u['zeynep.arslan']);

        // ------------------------------------------------------------ Süreçler
        // [anahtar, ad, birim, sahip, MTPD, RTO, RPO, asgari hizmet, kişi, yoğun dönem, sistemsiz çalışma, etki profili, durum]
        $P = [
            ['siparis', 'Sipariş alma ve faturalama', 'Satış', 'mehmet.kaya', '24', '8', '1', 'Büyük zincir müşterilerin siparişleri', 4, 'Ay sonu ve bayram öncesi',
             "Siparişler telefonla alınıp ortak tablodaki şablona yazılır.\nERP dönünce satış destek ekibi tabloyu sisteme girer.", [3, 3, 2, 2, 3], 'approved'],
            ['eticaret', 'E-ticaret mağazası', 'Satış', 'mehmet.kaya', '12', '4', '0,5', 'Mağaza açık, ödeme alınıyor', 2, 'Kampanya haftaları',
             'Mağaza bakım sayfasına alınır; sosyal medyadan duyuru yapılır.', [4, 4, 1, 3, 2], 'approved'],
            ['cagri', 'Müşteri hizmetleri çağrı merkezi', 'Satış', 'mehmet.kaya', '24', '4', '4', 'Şikâyet ve iade hattı', 3, 'Pazartesi sabahları',
             'Gelen aramalar yönlendirme ile iki cep telefonuna aktarılır.', [2, 4, 1, 3, 2], 'approved'],
            ['sevkiyat', 'Depo sevkiyat', 'Lojistik', 'can.yildiz', '24', '8', '4', 'Soğuk zincir ürünlerin sevkiyatı', 6, 'Hafta içi 05:00–11:00',
             'Sevk irsaliyeleri matbu formla kesilir; plakalar ve yükleme listesi elle tutulur.', [3, 3, 2, 1, 4], 'approved'],
            ['malkabul', 'Mal kabul', 'Lojistik', 'can.yildiz', '72', '24', '8', 'Soğuk zincir ürünlerin kabulü', 2, '',
             'Kabul kâğıt formla yapılır, giriş sonradan sisteme işlenir.', [2, 1, 2, 1, 3], 'approved'],
            ['odeme', 'Tedarikçi ödemeleri', 'Muhasebe', 'ayse.demir', '72', '24', '4', 'Vadesi gelen ödemeler', 2, 'Her ayın 15\'i ve son iş günü',
             'Acil ödemeler banka şubesi aracılığıyla talimatla yapılır.', [3, 1, 3, 2, 1], 'approved'],
            ['efatura', 'E-fatura ve e-defter gönderimi', 'Muhasebe', 'ayse.demir', '72', '24', '4', 'Günlük e-fatura gönderimi', 1, 'Ay sonu',
             'Faturalar kesilir, entegratör dönünce toplu gönderilir. Yasal süre 7 gün.', [2, 2, 4, 1, 1], 'approved'],
            ['bordro', 'Bordro ve maaş ödemesi', 'İnsan Kaynakları', 'ayse.demir', '168', '72', '24', 'Maaşların zamanında yatması', 1, 'Ayın son haftası',
             'Bir önceki ayın bordrosu esas alınarak avans ödenir.', [2, 0, 3, 2, 1], 'approved'],
            ['uretim', 'Üretim planlama', 'Üretim', 'can.yildiz', '48', '24', '8', 'Haftalık üretim planı', 2, '',
             '', [2, 2, 1, 1, 3], 'draft'],
            ['web', 'Kurumsal web sitesi', 'Pazarlama', 'mehmet.kaya', '168', '72', '24', '', 1, '',
             'Sosyal medya hesaplarından duyuru yapılır.', [0, 1, 0, 2, 0], 'submitted'],
        ];
        $proc = [];
        foreach ($P as [$k, $name, $dept, $owner, $mtpd, $rto, $rpo, $mbco, $staff, $peak, $work, $profile, $status]) {
            $proc[$k] = Processes::save(null, [
                'name' => $name, 'department' => $dept, 'owner_user_id' => (string) $uid($owner),
                'mtpd_hours' => $mtpd, 'rto_hours' => $rto, 'rpo_hours' => $rpo, 'mbco' => $mbco,
                'min_staff' => (string) $staff, 'peak' => $peak, 'workaround' => $work, 'impact' => self::impacts($profile),
            ]);
            if ($status !== 'draft') {
                Processes::submit($proc[$k]);
            }
            if ($status === 'approved') {
                Processes::approve($proc[$k], $uid('zeynep.arslan'));
            }
        }

        // ------------------------------------------------------------ Kaynaklar
        $ago = static fn (int $d) => date('Y-m-d', strtotime("-$d days"));
        $R = [
            'erp'     => ['system', 'ERP (Logo Tiger)', 'Sipariş, fatura, stok ve cari hesaplar', 'Logo iş ortağı destek: 0212 555 01 10', '6', '4', $ago(120), ''],
            'shop'    => ['system', 'E-ticaret platformu', 'Bulut üzerinde mağaza ve ödeme altyapısı', 'Platform destek portalı', '2', '0,5', $ago(60), ''],
            'pbx'     => ['system', 'IP santral', 'Çağrı merkezi hatları ve kuyrukları', 'Santral bakım firması: 0216 555 02 20', '8', '24', '', ''],
            'wms'     => ['system', 'Depo yönetim sistemi (WMS)', 'Raf, toplama ve sevkiyat', '', '4', '1', $ago(30), ''],
            'payroll' => ['system', 'Bordro yazılımı', 'Bordro hesaplama ve SGK bildirgeleri', '', '24', '24', $ago(400), ''],
            'isp'     => ['supplier', 'İnternet servis sağlayıcı', 'Merkez ofis ve depo fiber hatları', 'Kurumsal destek: 0850 555 03 30', '4', '', '', 'Yedek 4.5G modem (merkez ofis)'],
            'einv'    => ['supplier', 'E-fatura özel entegratörü', 'E-fatura, e-arşiv ve e-defter gönderimi', 'Destek: 0850 555 04 40', '4', '', '', ''],
            'bank'    => ['supplier', 'Banka entegrasyonu (ana banka)', 'Toplu ödeme ve hesap hareketleri', 'Kurumsal şube: 0212 555 05 50', '2', '', '', 'İkinci bankadan şube talimatı'],
            'cargo'   => ['supplier', 'Kargo firması', 'E-ticaret siparişlerinin teslimi', '', '24', '', '', 'Anlaşmalı ikinci kargo firması'],
            'hq'      => ['site', 'Merkez ofis', 'Satış, muhasebe, İK ve çağrı merkezi', '', '48', '', '', 'Depo binası toplantı salonu (20 kişi) ve evden çalışma'],
            'depot'   => ['site', 'Ana depo', 'Soğuk hava depoları ve yükleme rampaları', '', '72', '', '', ''],
            'burak'   => ['person', 'Burak Aydın (ERP yöneticisi)', 'ERP sunucusu ve veritabanı', '0532 555 10 10', '', '', '', 'Emre Koç (yetki ve parola kasası erişimi var)'],
            'seda'    => ['person', 'Seda Ekinci (bordro uzmanı)', 'Bordro hesaplama ve banka listesi', '0532 555 10 20', '', '', '', ''],
            'team'    => ['other', 'Sevkiyat ekibi (sabah vardiyası)', 'Forklift ehliyetli 6 kişi', '', '', '', '', ''],
        ];
        $res = [];
        foreach ($R as $k => [$kind, $name, $desc, $contact, $rec, $bak, $tested, $alt]) {
            $res[$k] = Resources::save(null, ['kind' => $kind, 'name' => $name, 'description' => $desc, 'contact' => $contact,
                'recovery_hours' => $rec, 'backup_hours' => $bak, 'restore_tested_on' => $tested, 'alternative' => $alt]);
        }
        $links = [
            'siparis'  => ['erp' => 'Sipariş ve fatura', 'isp' => '', 'hq' => '', 'burak' => 'Sunucu arızasında'],
            'eticaret' => ['shop' => '', 'cargo' => 'Teslimat', 'bank' => 'Sanal POS'],
            'cagri'    => ['pbx' => '', 'isp' => '', 'hq' => ''],
            'sevkiyat' => ['wms' => '', 'erp' => 'İrsaliye', 'depot' => '', 'team' => ''],
            'malkabul' => ['wms' => '', 'depot' => ''],
            'odeme'    => ['erp' => '', 'bank' => '', 'hq' => ''],
            'efatura'  => ['erp' => '', 'einv' => ''],
            'bordro'   => ['payroll' => '', 'bank' => 'Maaş listesi', 'seda' => ''],
            'uretim'   => ['erp' => ''],
        ];
        foreach ($links as $p => $rs) {
            foreach ($rs as $r => $note) {
                Processes::link($proc[$p], $res[$r], $note === '' ? null : $note);
            }
        }

        // ------------------------------------------------------------ Planlar
        $plan1 = Plans::save(null, ['title' => 'ERP ve depo sistemleri kesintisi', 'scenario' => 'it_outage', 'owner_user_id' => (string) $uid('zeynep.arslan'),
            'scope' => 'ERP, WMS ve bunlara bağlı sipariş, sevkiyat ve mal kabul süreçleri.',
            'activation' => "ERP ya da WMS 1 saatten uzun çalışmazsa Bilgi İşlem Müdürü planı başlatır.\nMesai dışında nöbetçi sistem yöneticisi kriz ekibi liderini arar.",
            'assembly' => 'Merkez ofis 2. kat toplantı salonu; ulaşılamazsa telefon konferansı',
            'processes' => [$proc['siparis'], $proc['sevkiyat'], $proc['malkabul']]]);
        $steps1 = [
            ['activate', 'Arızanın kapsamını belirle: hangi sistemler çalışmıyor, tahmini süre ne?', 'Bilgi işlem', '0,5'],
            ['activate', 'Kriz ekibini çağrı listesine göre ara; toplanma yerini bildir.', 'Bilgi İşlem Müdürü', '1'],
            ['respond', 'Satış ve depoya elle çalışmaya geçme talimatı ver; matbu formları dağıt.', 'Süreç sahipleri', '1'],
            ['respond', 'Büyük müşterilere gecikme bilgisi ver.', 'Satış Müdürü', '2'],
            ['recover', 'ERP veritabanını son yedekten ayağa kaldır; bütünlük kontrolü yap.', 'ERP yöneticisi', '6'],
            ['recover', 'WMS bağlantısını doğrula, bekleyen sevk emirlerini yeniden gönder.', 'Bilgi işlem', '7'],
            ['resume', 'Elle tutulan sipariş ve irsaliyeleri sisteme gir, mutabakat yap.', 'Satış destek ve depo', '24'],
            ['resume', 'Kesinti kaydını kapat, sonradan değerlendirme toplantısı yap.', 'Süreklilik sorumlusu', '72'],
        ];
        self::steps($plan1, $steps1);
        Plans::submit($plan1);
        Plans::approve($plan1, $uid('selin.celik'));

        $plan2 = Plans::save(null, ['title' => 'Merkez ofis kullanılamaz', 'scenario' => 'site_loss', 'owner_user_id' => (string) $uid('zeynep.arslan'),
            'scope' => 'Merkez ofiste çalışan satış, muhasebe, İK ve çağrı merkezi.',
            'activation' => 'Bina yangın, su baskını, elektrik ya da erişim yasağı nedeniyle 4 saatten uzun kullanılamayacaksa Genel Müdür başlatır.',
            'assembly' => 'Ana depo idari bina toplantı salonu',
            'processes' => [$proc['cagri'], $proc['odeme'], $proc['bordro']]]);
        self::steps($plan2, [
            ['activate', 'Personelin güvende olduğunu doğrula; yoklama al.', 'Bina sorumlusu', '0,5'],
            ['activate', 'Kriz ekibini ara, durumu ve tahmini süreyi paylaş.', 'Kriz ekibi lideri', '1'],
            ['respond', 'Çağrı merkezi hatlarını cep telefonlarına yönlendir.', 'Bilgi işlem', '2'],
            ['recover', 'Kritik personeli depo binasına ya da evden çalışmaya yönlendir; dizüstü ve VPN dağıt.', 'Bilgi işlem', '8'],
            ['recover', 'Vadesi gelen ödemeleri ikinci bankadan talimatla yap.', 'Muhasebe Müdürü', '24'],
            ['resume', 'Binaya dönüş için hasar tespiti ve izin al.', 'İdari işler', '168'],
        ]);
        Plans::submit($plan2);
        Plans::approve($plan2, $uid('selin.celik'));

        $plan3 = Plans::save(null, ['title' => 'Fidye yazılımı saldırısı', 'scenario' => 'cyber', 'owner_user_id' => (string) $uid('zeynep.arslan'),
            'activation' => 'Şifrelenmiş dosya, fidye notu ya da EDR alarmı görülürse Bilgi Güvenliği Uzmanı başlatır.',
            'assembly' => 'Telefon konferansı (kurum e-postası kullanılmaz)',
            'processes' => [$proc['eticaret'], $proc['siparis'], $proc['efatura']]]);
        self::steps($plan3, [
            ['activate', 'Etkilenen makineleri ağdan ayır; internet çıkışını kapat.', 'Bilgi işlem', '0,5'],
            ['respond', 'Siber sigorta ve olay müdahale firmasını ara; KVKK bildirim süresini başlat.', 'Bilgi Güvenliği Uzmanı', '2'],
            ['recover', 'Değişmez yedekten temiz ortamda geri dön.', 'Bilgi işlem', '24'],
        ]);
        Plans::submit($plan3);

        $plan4 = Plans::save(null, ['title' => 'E-fatura entegratörü kesintisi', 'scenario' => 'supplier_loss', 'owner_user_id' => (string) $uid('ayse.demir'),
            'processes' => [$proc['efatura']]]);
        self::steps($plan4, [['activate', 'Entegratörün durum sayfasını ve destek hattını kontrol et.', 'Muhasebe', '1']]);

        // ------------------------------------------------------------ Çağrı listesi
        $c = [];
        $C = [
            ['gm', 'Hakan Yıldız', 'Genel Müdür, kriz ekibi lideri', 'crisis', '0532 555 20 01', '', null, null],
            ['selin', 'Selin Çelik', 'Bilgi İşlem Müdürü', 'crisis', '0532 555 20 02', '0216 555 20 02', 'gm', null],
            ['zeynep', 'Zeynep Arslan', 'Bilgi Güvenliği Uzmanı, süreklilik sorumlusu', 'crisis', '0532 555 20 03', '', 'gm', null],
            ['ayse', 'Ayşe Demir', 'Muhasebe Müdürü', 'business', '0532 555 20 04', '', 'gm', null],
            ['mehmet', 'Mehmet Kaya', 'Satış Müdürü', 'business', '0532 555 20 05', '', 'gm', null],
            ['can', 'Can Yıldız', 'Lojistik Müdürü', 'business', '0532 555 20 06', '', 'gm', null],
            ['burak', 'Burak Aydın', 'Sistem yöneticisi (ERP)', 'it', '0532 555 20 07', '', 'selin', null],
            ['emre', 'Emre Koç', 'Ağ uzmanı', 'it', '0532 555 20 08', '', 'selin', null],
            ['murat', 'Murat Çetin', 'Depo şefi', 'business', '0532 555 20 09', '', 'can', null],
            ['bina', 'Kemal Şen', 'İdari işler ve bina sorumlusu', 'facility', '0532 555 20 10', '', 'gm', null],
            ['isp', 'İnternet sağlayıcı', 'Kurumsal arıza hattı (müşteri no 448812)', 'external', '0850 555 03 30', '', 'emre', null],
            ['logo', 'Logo iş ortağı', 'ERP destek hattı', 'external', '0212 555 01 10', '', 'burak', null],
        ];
        foreach ($C as $i => [$k, $name, $role, $team, $phone, $alt, $caller]) {
            $c[$k] = Contacts::save(null, ['name' => $name, 'role' => $role, 'team' => $team, 'phone' => $phone, 'phone_alt' => $alt,
                'email' => in_array($team, ['external', 'facility'], true) ? '' : self::slug($name) . '@' . self::DOMAIN,
                'caller_id' => $caller ? (string) $c[$caller] : '', 'sort' => (string) $i]);
        }
        Contacts::save($c['burak'], ['name' => 'Burak Aydın', 'role' => 'Sistem yöneticisi (ERP)', 'team' => 'it', 'phone' => '0532 555 20 07',
            'email' => 'burak.aydin@' . self::DOMAIN, 'caller_id' => (string) $c['selin'], 'deputy_id' => (string) $c['emre'], 'sort' => '6']);
        Contacts::verify(array_values($c));
        Db::exec('UPDATE contacts SET verified_on = ? WHERE id IN (?, ?)', [$ago(240), $c['murat'], $c['logo']]);

        // ------------------------------------------------------------ Tatbikatlar
        $x1 = Exercises::save(null, ['title' => 'ERP sunucusu çöktü: masa başı tatbikat', 'kind' => 'tabletop', 'plan_id' => (string) $plan1,
            'planned_on' => $ago(95), 'facilitator' => 'Zeynep Arslan',
            'scenario' => 'Salı 08:30. ERP veritabanı sunucusunun diski arızalandı. Sipariş ve sevkiyat duruyor; ay sonuna iki gün var.',
            'objectives' => "Elle çalışmaya ne kadar sürede geçildiğini görmek.\nERP'nin yedekten dönüş süresini hedefle karşılaştırmak."]);
        $x1id = (int) Db::value('SELECT id FROM exercises WHERE code = ?', [$x1]);
        Exercises::complete($x1id, ['held_on' => $ago(92), 'result' => 'partial', 'participants' => 'Selin Çelik, Zeynep Arslan, Mehmet Kaya, Can Yıldız, Burak Aydın, Murat Çetin',
            'summary' => "Elle çalışmaya 1 saatte geçildi. ERP'nin yedekten dönüşü 10 saat sürdü; sipariş sürecinin hedefi 8 saat. Matbu sevk formlarının bir kısmı eskiydi."],
            [$proc['siparis'] => '10', $proc['sevkiyat'] => '6'],
            [$proc['siparis'] => 'Yedek 4 saatlik; geri yükleme ve kontrol uzun sürdü.']);
        $f1 = Findings::create(['exercise_id' => (string) $x1id, 'title' => 'ERP yedeğinden dönüş hedefi tutmuyor: saatlik yedek ve hazır yedek sunucu değerlendirilsin',
            'severity' => 'high', 'owner_user_id' => (string) $uid('selin.celik'), 'due_on' => date('Y-m-d', strtotime('+45 days')),
            'detail' => 'Tatbikatta dönüş 10 saat sürdü; sipariş sürecinin RTO\'su 8 saat, RPO\'su 1 saat.']);
        $f2 = Findings::create(['exercise_id' => (string) $x1id, 'title' => 'Depodaki matbu sevk irsaliyesi formları güncel değil',
            'severity' => 'medium', 'owner_user_id' => (string) $uid('can.yildiz'), 'due_on' => $ago(60)]);
        $f3 = Findings::create(['exercise_id' => (string) $x1id, 'title' => 'ERP yöneticisinin yedeği parola kasasına erişemiyor',
            'severity' => 'high', 'owner_user_id' => (string) $uid('selin.celik'), 'due_on' => $ago(70)]);
        Findings::close((int) Db::value('SELECT id FROM findings WHERE code = ?', [$f3]), 'Emre Koç parola kasasına eklendi, erişimi denendi (iş kaydı 4512).');

        Exercises::save(null, ['title' => 'Merkez ofis boşaltıldı: adım adım gözden geçirme', 'kind' => 'walkthrough', 'plan_id' => (string) $plan2,
            'planned_on' => date('Y-m-d', strtotime('+20 days')), 'facilitator' => 'Zeynep Arslan',
            'scenario' => 'Sabah 10:00 binada su baskını. Bina en az 3 gün kullanılamayacak.',
            'objectives' => "Çağrı merkezi hatlarının 2 saatte yönlendirilebildiğini görmek.\nÖdeme talimatının ikinci bankadan verilebildiğini denemek."]);
        Exercises::save(null, ['title' => 'Çağrı ağacı denemesi', 'kind' => 'simulation', 'plan_id' => (string) $plan1,
            'planned_on' => date('Y-m-d', strtotime('+60 days')), 'facilitator' => 'Selin Çelik',
            'objectives' => 'Kriz ekibine 30 dakikada ulaşılabildiğini ve numaraların güncel olduğunu doğrulamak.']);

        // ------------------------------------------------------------ Kesinti
        $day = date('Y-m-d', strtotime('-38 days'));
        $code = Incidents::declare(['title' => 'Merkez ofiste internet kesintisi', 'scenario' => 'it_outage', 'severity' => 'major',
            'started_at' => "$day 09:10", 'description' => 'Fiber hatta kazı sırasında kopma. Merkez ofiste internet ve IP santral dış hatları yok.',
            'processes' => [$proc['cagri'], $proc['siparis']]]);
        $iid = (int) Db::value('SELECT id FROM incidents WHERE code = ?', [$code]);
        Incidents::activatePlan($iid, $plan1, "$day 09:35");
        Incidents::event($iid, 'Servis sağlayıcıda arıza kaydı açıldı; tahmini süre 4–6 saat.', "$day 09:40");
        Incidents::event($iid, 'Yedek 4.5G modem elle devreye alındı; ERP erişimi geldi, santral dış hatları hâlâ yok.', "$day 11:20");
        Incidents::restore($iid, $proc['siparis'], "$day 11:30");
        Incidents::event($iid, 'Fiber onarıldı, santral dış hatları açıldı.', "$day 14:35");
        Incidents::restore($iid, $proc['cagri'], "$day 14:40");
        Incidents::close($iid, ['resolved_at' => "$day 14:45",
            'lessons' => "Yedek hat otomatik devreye girmedi; elle geçiş 2 saat sürdü.\nÇağrı merkezinin hatları yedek hatta taşınamıyor; hedef 4 saatti, kesinti 5,5 saat sürdü.\nÇağrı listesi işe yaradı, herkese 20 dakikada ulaşıldı."]);
        Findings::create(['incident_id' => (string) $iid, 'title' => 'Yedek internet hattı otomatik devreye girmiyor',
            'severity' => 'high', 'owner_user_id' => (string) $uid('selin.celik'), 'due_on' => date('Y-m-d', strtotime('+14 days'))]);
        Findings::create(['incident_id' => (string) $iid, 'title' => 'Çağrı merkezi için ikinci operatör hattı (SIP) alınsın',
            'severity' => 'medium', 'owner_user_id' => (string) $uid('mehmet.kaya'), 'due_on' => date('Y-m-d', strtotime('+30 days'))]);
        Findings::create(['title' => 'İç denetim: bordro uzmanının yerine geçecek kişi belirlenmemiş', 'severity' => 'medium',
            'owner_user_id' => (string) $uid('ayse.demir'), 'due_on' => date('Y-m-d', strtotime('+21 days')),
            'detail' => 'Yıllık iç denetim raporu, madde 7.']);

        Auth::actAs(null);
        return [
            'processes' => count($proc), 'resources' => count($res), 'plans' => 4, 'contacts' => count($c),
            'exercises' => 3, 'incidents' => 1, 'findings' => (int) Db::value('SELECT COUNT(*) FROM findings'),
        ];
    }

    /** Etki profili: kategori başına "4 saatteki" puan; sonraki ufuklarda artar (en çok 4). */
    private static function impacts(array $profile): array
    {
        $out = [];
        foreach (array_keys(Dayanak::IMPACTS) as $i => $cat) {
            $base = $profile[$i] ?? 0;
            foreach (array_keys(Dayanak::HORIZONS) as $j => $h) {
                $out[$cat][$h] = (string) min(4, max(0, $base - 1 + $j));
            }
        }
        return $out;
    }

    private static function steps(int $planId, array $steps): void
    {
        foreach ($steps as [$phase, $action, $who, $within]) {
            Plans::saveStep($planId, null, ['phase' => $phase, 'action' => $action, 'responsible' => $who, 'within_hours' => $within]);
        }
    }

    private static function slug(string $name): string
    {
        return strtr(mb_strtolower($name), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', ' ' => '.', 'i̇' => 'i']);
    }

    private static function user(string $email, string $name, string $role, string $password): array
    {
        $id = Db::insert('INSERT INTO users (email, name, role, password_hash) VALUES (?, ?, ?, ?)', [$email, $name, $role, password_hash($password, PASSWORD_DEFAULT)]);
        return ['id' => $id, 'email' => $email, 'name' => $name, 'role' => $role, 'totp_enabled' => 0];
    }
}
