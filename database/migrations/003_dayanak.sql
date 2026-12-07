-- Dayanak — iş sürekliliği. Alan şeması.
-- Süreler saat cinsindendir (0,5 saat gibi değerler için DECIMAL).

SET NAMES utf8mb4;

-- ------------------------------------------------------------------ Hesap yardımcıları
CREATE TABLE invites (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_by  INT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_invite_user (user_id),
    CONSTRAINT fk_invite_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mail_log (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind         VARCHAR(32) NOT NULL,
    recipient    VARCHAR(190) NOT NULL,
    user_id      INT UNSIGNED NULL,
    subject      VARCHAR(255) NOT NULL,
    status       ENUM('sent','failed','skipped') NOT NULL,
    error        VARCHAR(500) NULL,
    sent_on      DATE NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mail_dedupe (kind, user_id, sent_on),
    KEY idx_mail_time (created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Süreçler ve iş etki analizi
CREATE TABLE processes (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(160) NOT NULL UNIQUE,
    department     VARCHAR(120) NULL,
    description    VARCHAR(2000) NULL,
    owner_user_id  INT UNSIGNED NULL,
    status         ENUM('draft','submitted','approved') NOT NULL DEFAULT 'draft',
    mtpd_hours     DECIMAL(6,1) NULL,   -- en uzun kabul edilebilir kesinti
    rto_hours      DECIMAL(6,1) NULL,   -- kurtarma süresi hedefi
    rpo_hours      DECIMAL(6,1) NULL,   -- kabul edilebilir veri kaybı
    mbco           VARCHAR(500) NULL,   -- kesinti sırasında asgari hizmet düzeyi
    min_staff      SMALLINT UNSIGNED NULL,
    peak           VARCHAR(300) NULL,   -- yoğun dönemler
    workaround     VARCHAR(2000) NULL,  -- sistemler yokken elle çalışma yolu
    review_due     DATE NULL,
    submitted_at   DATETIME NULL,
    approved_by    INT UNSIGNED NULL,
    approved_at    DATETIME NULL,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_proc_owner FOREIGN KEY (owner_user_id) REFERENCES users (id),
    CONSTRAINT fk_proc_approver FOREIGN KEY (approved_by) REFERENCES users (id),
    CONSTRAINT chk_proc_hours CHECK (COALESCE(mtpd_hours, 0) >= 0 AND COALESCE(rto_hours, 0) >= 0 AND COALESCE(rpo_hours, 0) >= 0)
) ENGINE=InnoDB;

-- Zamana göre etki: 0 yok · 1 düşük · 2 orta · 3 yüksek · 4 çok yüksek.
-- horizon: 4 = 4 saat, 24 = 1 gün, 72 = 3 gün, 168 = 1 hafta.
CREATE TABLE process_impacts (
    process_id  INT UNSIGNED NOT NULL,
    category    ENUM('financial','customer','legal','reputation','operational') NOT NULL,
    horizon     SMALLINT UNSIGNED NOT NULL,
    score       TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (process_id, category, horizon),
    CONSTRAINT fk_imp_proc FOREIGN KEY (process_id) REFERENCES processes (id) ON DELETE CASCADE,
    CONSTRAINT chk_imp CHECK (score BETWEEN 0 AND 4 AND horizon IN (4, 24, 72, 168))
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Kaynaklar (bağımlılıklar)
CREATE TABLE resources (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind               ENUM('system','supplier','person','site','other') NOT NULL,
    name               VARCHAR(160) NOT NULL,
    description        VARCHAR(1000) NULL,
    contact            VARCHAR(300) NULL,     -- sorumlu, telefon, sözleşme no.
    recovery_hours     DECIMAL(6,1) NULL,     -- sistem: yeniden ayağa kalkma; tedarikçi: sözleşmedeki süre; yer: alternatife geçiş
    backup_hours       DECIMAL(6,1) NULL,     -- yalnız sistem: yedekleme aralığı (olası veri kaybı)
    restore_tested_on  DATE NULL,             -- yalnız sistem: yedekten son geri dönüş denemesi
    alternative        VARCHAR(500) NULL,     -- yedek kişi, yedek tedarikçi, alternatif yer, elle yol
    is_active          TINYINT(1) NOT NULL DEFAULT 1,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_res (kind, name),
    CONSTRAINT chk_res_hours CHECK (COALESCE(recovery_hours, 0) >= 0 AND COALESCE(backup_hours, 0) >= 0)
) ENGINE=InnoDB;

CREATE TABLE process_resources (
    process_id   INT UNSIGNED NOT NULL,
    resource_id  INT UNSIGNED NOT NULL,
    note         VARCHAR(300) NULL,
    PRIMARY KEY (process_id, resource_id),
    KEY idx_pr_res (resource_id),
    CONSTRAINT fk_pr_proc FOREIGN KEY (process_id) REFERENCES processes (id) ON DELETE CASCADE,
    CONSTRAINT fk_pr_res FOREIGN KEY (resource_id) REFERENCES resources (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Planlar
CREATE TABLE plans (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20) NOT NULL UNIQUE,
    title          VARCHAR(200) NOT NULL,
    scenario       ENUM('it_outage','site_loss','staff_loss','supplier_loss','cyber','other') NOT NULL,
    scope          VARCHAR(2000) NULL,
    activation     VARCHAR(2000) NULL,   -- ne zaman, kim devreye alır
    assembly       VARCHAR(300) NULL,    -- toplanma yeri / kriz odası / çevrim içi toplantı
    owner_user_id  INT UNSIGNED NULL,
    status         ENUM('draft','submitted','approved','retired') NOT NULL DEFAULT 'draft',
    version        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    review_due     DATE NULL,
    approved_by    INT UNSIGNED NULL,
    approved_at    DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_plan_owner FOREIGN KEY (owner_user_id) REFERENCES users (id),
    CONSTRAINT fk_plan_approver FOREIGN KEY (approved_by) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE plan_processes (
    plan_id     INT UNSIGNED NOT NULL,
    process_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (plan_id, process_id),
    KEY idx_pp_proc (process_id),
    CONSTRAINT fk_pp_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_proc FOREIGN KEY (process_id) REFERENCES processes (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Aşamalar: devreye alma → müdahale → kurtarma → normale dönüş.
CREATE TABLE plan_steps (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id       INT UNSIGNED NOT NULL,
    phase         ENUM('activate','respond','recover','resume') NOT NULL,
    seq           SMALLINT UNSIGNED NOT NULL,
    action        VARCHAR(1000) NOT NULL,
    responsible   VARCHAR(160) NULL,
    within_hours  DECIMAL(6,1) NULL,   -- planın devreye alınmasından itibaren hedef süre
    KEY idx_step_plan (plan_id, phase, seq),
    CONSTRAINT fk_step_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Onaylanan her sürümün değişmez kopyası (004: değiştirilemez, silinemez).
CREATE TABLE plan_versions (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id      INT UNSIGNED NOT NULL,
    version      SMALLINT UNSIGNED NOT NULL,
    snapshot     MEDIUMTEXT NOT NULL,
    approved_by  INT UNSIGNED NOT NULL,
    approved_at  DATETIME NOT NULL,
    UNIQUE KEY uq_pv (plan_id, version),
    CONSTRAINT fk_pv_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Çağrı listesi
CREATE TABLE contacts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(120) NOT NULL,
    role         VARCHAR(160) NOT NULL,      -- kriz ekibindeki görevi
    team         ENUM('crisis','it','facility','comm','business','external') NOT NULL DEFAULT 'business',
    phone        VARCHAR(40) NOT NULL,
    phone_alt    VARCHAR(40) NULL,
    email        VARCHAR(190) NULL,
    caller_id    INT UNSIGNED NULL,          -- bu kişiyi kim arar (çağrı ağacı)
    deputy_id    INT UNSIGNED NULL,          -- ulaşılamazsa kim
    verified_on  DATE NULL,                  -- numaralar en son ne zaman doğrulandı
    sort         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ct_caller FOREIGN KEY (caller_id) REFERENCES contacts (id) ON DELETE SET NULL,
    CONSTRAINT fk_ct_deputy FOREIGN KEY (deputy_id) REFERENCES contacts (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Tatbikatlar
CREATE TABLE exercises (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code         VARCHAR(20) NOT NULL UNIQUE,
    title        VARCHAR(200) NOT NULL,
    kind         ENUM('tabletop','walkthrough','simulation','full') NOT NULL,
    plan_id      INT UNSIGNED NULL,
    planned_on   DATE NOT NULL,
    status       ENUM('planned','done','cancelled') NOT NULL DEFAULT 'planned',
    facilitator  VARCHAR(160) NULL,
    scenario     VARCHAR(3000) NULL,
    objectives   VARCHAR(2000) NULL,
    held_on      DATE NULL,
    participants VARCHAR(1000) NULL,
    result       ENUM('pass','partial','fail') NULL,
    summary      VARCHAR(4000) NULL,
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ex_plan (plan_id, status, held_on),
    CONSTRAINT fk_ex_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB;

-- Tatbikatta süreç başına ölçülen kurtarma süresi.
CREATE TABLE exercise_results (
    exercise_id     INT UNSIGNED NOT NULL,
    process_id      INT UNSIGNED NOT NULL,
    achieved_hours  DECIMAL(6,1) NOT NULL,
    note            VARCHAR(500) NULL,
    PRIMARY KEY (exercise_id, process_id),
    CONSTRAINT fk_er_ex FOREIGN KEY (exercise_id) REFERENCES exercises (id),
    CONSTRAINT fk_er_proc FOREIGN KEY (process_id) REFERENCES processes (id),
    CONSTRAINT chk_er CHECK (achieved_hours >= 0)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Gerçek kesintiler
CREATE TABLE incidents (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code         VARCHAR(20) NOT NULL UNIQUE,
    title        VARCHAR(200) NOT NULL,
    scenario     ENUM('it_outage','site_loss','staff_loss','supplier_loss','cyber','other') NOT NULL,
    severity     ENUM('minor','major','crisis') NOT NULL DEFAULT 'major',
    status       ENUM('open','closed') NOT NULL DEFAULT 'open',
    started_at   DATETIME NOT NULL,
    resolved_at  DATETIME NULL,
    description  VARCHAR(4000) NULL,
    lessons      VARCHAR(4000) NULL,          -- sonradan değerlendirme
    created_by   INT UNSIGNED NULL,
    closed_at    DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE incident_processes (
    incident_id  INT UNSIGNED NOT NULL,
    process_id   INT UNSIGNED NOT NULL,
    down_at      DATETIME NOT NULL,
    restored_at  DATETIME NULL,
    PRIMARY KEY (incident_id, process_id),
    CONSTRAINT fk_ip_inc FOREIGN KEY (incident_id) REFERENCES incidents (id),
    CONSTRAINT fk_ip_proc FOREIGN KEY (process_id) REFERENCES processes (id)
) ENGINE=InnoDB;

CREATE TABLE incident_plans (
    incident_id   INT UNSIGNED NOT NULL,
    plan_id       INT UNSIGNED NOT NULL,
    activated_at  DATETIME NOT NULL,
    PRIMARY KEY (incident_id, plan_id),
    CONSTRAINT fk_ipl_inc FOREIGN KEY (incident_id) REFERENCES incidents (id),
    CONSTRAINT fk_ipl_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB;

-- Zaman çizelgesi: yalnızca eklenebilir.
CREATE TABLE incident_events (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    incident_id  INT UNSIGNED NOT NULL,
    at           DATETIME NOT NULL,
    note         VARCHAR(2000) NOT NULL,
    user_id      INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ev_inc (incident_id, at),
    CONSTRAINT fk_ev_inc FOREIGN KEY (incident_id) REFERENCES incidents (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------------ Bulgular ve aksiyonlar
CREATE TABLE findings (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20) NOT NULL UNIQUE,
    source         ENUM('exercise','incident','other') NOT NULL,
    exercise_id    INT UNSIGNED NULL,
    incident_id    INT UNSIGNED NULL,
    title          VARCHAR(300) NOT NULL,
    detail         VARCHAR(3000) NULL,
    severity       ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    owner_user_id  INT UNSIGNED NULL,
    due_on         DATE NULL,
    status         ENUM('open','done') NOT NULL DEFAULT 'open',
    closure_note   VARCHAR(2000) NULL,
    closed_by      INT UNSIGNED NULL,
    closed_at      DATETIME NULL,
    created_by     INT UNSIGNED NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_fd_status (status, due_on),
    CONSTRAINT fk_fd_ex FOREIGN KEY (exercise_id) REFERENCES exercises (id),
    CONSTRAINT fk_fd_inc FOREIGN KEY (incident_id) REFERENCES incidents (id),
    CONSTRAINT fk_fd_owner FOREIGN KEY (owner_user_id) REFERENCES users (id)
) ENGINE=InnoDB;
