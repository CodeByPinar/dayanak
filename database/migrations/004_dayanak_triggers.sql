-- delimiter //
-- İş kuralları. Uygulama hesabı tetikleyicileri değiştiremez; kurallar uygulama
-- kodunu atlayan bir istekte de geçerlidir.

-- ================================================================== Süreçler
CREATE TRIGGER trg_proc_bi BEFORE INSERT ON processes FOR EACH ROW
BEGIN
    IF NEW.status <> 'draft' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yeni süreç taslak olarak açılır.';
    END IF;
    IF NEW.rto_hours IS NOT NULL AND NEW.mtpd_hours IS NOT NULL AND NEW.rto_hours > NEW.mtpd_hours THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kurtarma süresi hedefi (RTO), en uzun kabul edilebilir kesinti süresinden (MTPD) uzun olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_proc_bu BEFORE UPDATE ON processes FOR EACH ROW
BEGIN
    IF NEW.rto_hours IS NOT NULL AND NEW.mtpd_hours IS NOT NULL AND NEW.rto_hours > NEW.mtpd_hours THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kurtarma süresi hedefi (RTO), en uzun kabul edilebilir kesinti süresinden (MTPD) uzun olamaz.';
    END IF;
    IF OLD.status = 'approved' AND NEW.status = 'approved' AND NOT (
           NEW.name <=> OLD.name AND NEW.department <=> OLD.department AND NEW.description <=> OLD.description
       AND NEW.owner_user_id <=> OLD.owner_user_id AND NEW.mtpd_hours <=> OLD.mtpd_hours AND NEW.rto_hours <=> OLD.rto_hours
       AND NEW.rpo_hours <=> OLD.rpo_hours AND NEW.mbco <=> OLD.mbco AND NEW.min_staff <=> OLD.min_staff
       AND NEW.peak <=> OLD.peak AND NEW.workaround <=> OLD.workaround) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı analiz değiştirilemez. Önce yeniden açın; değişiklik yeniden onaydan geçer.';
    END IF;
    IF NEW.status IN ('submitted', 'approved') AND (NEW.owner_user_id IS NULL OR NEW.mtpd_hours IS NULL OR NEW.rto_hours IS NULL OR NEW.rpo_hours IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaya göndermek için süreç sahibi, MTPD, RTO ve RPO dolu olmalı.';
    END IF;
    IF NEW.status = 'submitted' AND OLD.status = 'draft' THEN
        SET NEW.submitted_at = NOW();
    END IF;
    IF NEW.status = 'approved' AND OLD.status <> 'approved' THEN
        IF OLD.status <> 'submitted' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnızca onaya gönderilmiş analiz onaylanır.';
        END IF;
        IF NEW.approved_by IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylayan kişi belli olmalı.';
        END IF;
        IF NEW.approved_by = NEW.owner_user_id THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Süreç sahibi kendi analizini onaylayamaz.';
        END IF;
        SET NEW.approved_at = NOW();
    END IF;
    IF NEW.status = 'draft' AND OLD.status <> 'draft' THEN
        SET NEW.approved_by = NULL, NEW.approved_at = NULL, NEW.submitted_at = NULL;
    END IF;
END
//

CREATE TRIGGER trg_imp_bi BEFORE INSERT ON process_impacts FOR EACH ROW
BEGIN
    IF (SELECT status FROM processes WHERE id = NEW.process_id) = 'approved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı analizin etki tablosu değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_imp_bu BEFORE UPDATE ON process_impacts FOR EACH ROW
BEGIN
    IF (SELECT status FROM processes WHERE id = OLD.process_id) = 'approved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı analizin etki tablosu değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_imp_bd BEFORE DELETE ON process_impacts FOR EACH ROW
BEGIN
    IF (SELECT status FROM processes WHERE id = OLD.process_id) = 'approved' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı analizin etki tablosu değiştirilemez.';
    END IF;
END
//

-- ================================================================== Planlar
CREATE TRIGGER trg_plan_bi BEFORE INSERT ON plans FOR EACH ROW
BEGIN
    IF NEW.status <> 'draft' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yeni plan taslak olarak açılır.';
    END IF;
END
//

CREATE TRIGGER trg_plan_bu BEFORE UPDATE ON plans FOR EACH ROW
BEGIN
    IF OLD.status = 'retired' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yürürlükten kaldırılmış plan değiştirilemez.';
    END IF;
    IF OLD.status = 'approved' AND NEW.status = 'approved' AND NOT (
           NEW.title <=> OLD.title AND NEW.scenario <=> OLD.scenario AND NEW.scope <=> OLD.scope
       AND NEW.activation <=> OLD.activation AND NEW.assembly <=> OLD.assembly AND NEW.owner_user_id <=> OLD.owner_user_id
       AND NEW.version <=> OLD.version) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
    IF NEW.status IN ('submitted', 'approved') AND OLD.status NOT IN ('submitted', 'approved') OR (NEW.status = 'approved' AND OLD.status <> 'approved') THEN
        IF NEW.owner_user_id IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Planın sorumlusu seçilmeli.';
        END IF;
        IF (SELECT COUNT(*) FROM plan_steps WHERE plan_id = NEW.id) = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adımı olmayan plan onaya gönderilemez.';
        END IF;
        IF (SELECT COUNT(*) FROM plan_processes WHERE plan_id = NEW.id) = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hiçbir süreci kapsamayan plan onaya gönderilemez.';
        END IF;
    END IF;
    IF NEW.status = 'approved' AND OLD.status <> 'approved' THEN
        IF OLD.status <> 'submitted' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yalnızca onaya gönderilmiş plan onaylanır.';
        END IF;
        IF NEW.approved_by IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylayan kişi belli olmalı.';
        END IF;
        IF NEW.approved_by = NEW.owner_user_id THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Plan sorumlusu kendi planını onaylayamaz.';
        END IF;
        SET NEW.approved_at = NOW();
    END IF;
    -- Onaylı plandan yeni sürüm: taslağa döner, sürüm numarası artar.
    IF OLD.status = 'approved' AND NEW.status = 'draft' THEN
        SET NEW.version = OLD.version + 1;
    END IF;
    IF NEW.status = 'draft' AND OLD.status <> 'draft' THEN
        SET NEW.approved_by = NULL, NEW.approved_at = NULL;
    END IF;
END
//

CREATE TRIGGER trg_step_bi BEFORE INSERT ON plan_steps FOR EACH ROW
BEGIN
    IF (SELECT status FROM plans WHERE id = NEW.plan_id) IN ('approved', 'retired') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
END
//

CREATE TRIGGER trg_step_bu BEFORE UPDATE ON plan_steps FOR EACH ROW
BEGIN
    IF (SELECT status FROM plans WHERE id = OLD.plan_id) IN ('approved', 'retired') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
END
//

CREATE TRIGGER trg_step_bd BEFORE DELETE ON plan_steps FOR EACH ROW
BEGIN
    IF (SELECT status FROM plans WHERE id = OLD.plan_id) IN ('approved', 'retired') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
END
//

CREATE TRIGGER trg_pp_bi BEFORE INSERT ON plan_processes FOR EACH ROW
BEGIN
    IF (SELECT status FROM plans WHERE id = NEW.plan_id) IN ('approved', 'retired') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
END
//

CREATE TRIGGER trg_pp_bd BEFORE DELETE ON plan_processes FOR EACH ROW
BEGIN
    IF (SELECT status FROM plans WHERE id = OLD.plan_id) IN ('approved', 'retired') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan değiştirilemez; yeni sürüm başlatın.';
    END IF;
END
//

CREATE TRIGGER trg_pv_bu BEFORE UPDATE ON plan_versions FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan sürümleri değiştirilemez.';
END
//

CREATE TRIGGER trg_pv_bd BEFORE DELETE ON plan_versions FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Onaylı plan sürümleri silinemez.';
END
//

-- ================================================================== Çağrı listesi
CREATE TRIGGER trg_ct_bu BEFORE UPDATE ON contacts FOR EACH ROW
BEGIN
    IF NEW.caller_id = NEW.id OR NEW.deputy_id = NEW.id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kişi kendisini arayamaz ya da kendisinin yedeği olamaz.';
    END IF;
END
//

-- ================================================================== Tatbikatlar
CREATE TRIGGER trg_ex_bi BEFORE INSERT ON exercises FOR EACH ROW
BEGIN
    IF NEW.status <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tatbikat önce planlanır, sonra tamamlanır.';
    END IF;
END
//

CREATE TRIGGER trg_ex_bu BEFORE UPDATE ON exercises FOR EACH ROW
BEGIN
    IF OLD.status IN ('done', 'cancelled') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanan ya da iptal edilen tatbikat değiştirilemez.';
    END IF;
    IF NEW.status = 'done' THEN
        IF NEW.held_on IS NULL OR NEW.result IS NULL OR COALESCE(TRIM(NEW.summary), '') = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlamak için tarih, sonuç ve özet girin.';
        END IF;
        IF NEW.held_on > CURDATE() THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yapılmamış tatbikat tamamlanamaz: tarih ileride.';
        END IF;
    END IF;
END
//

CREATE TRIGGER trg_er_bi BEFORE INSERT ON exercise_results FOR EACH ROW
BEGIN
    IF (SELECT status FROM exercises WHERE id = NEW.exercise_id) <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanan tatbikatın sonuçları değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_er_bu BEFORE UPDATE ON exercise_results FOR EACH ROW
BEGIN
    IF (SELECT status FROM exercises WHERE id = OLD.exercise_id) <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanan tatbikatın sonuçları değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_er_bd BEFORE DELETE ON exercise_results FOR EACH ROW
BEGIN
    IF (SELECT status FROM exercises WHERE id = OLD.exercise_id) <> 'planned' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tamamlanan tatbikatın sonuçları değiştirilemez.';
    END IF;
END
//

-- ================================================================== Kesintiler
CREATE TRIGGER trg_inc_bi BEFORE INSERT ON incidents FOR EACH ROW
BEGIN
    IF NEW.status <> 'open' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kesinti kaydı açık olarak başlar.';
    END IF;
    IF NEW.started_at > NOW() + INTERVAL 5 MINUTE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kesintinin başlangıcı ileride olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_inc_bu BEFORE UPDATE ON incidents FOR EACH ROW
BEGIN
    IF OLD.status = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesinti kaydı değiştirilemez.';
    END IF;
    IF NEW.resolved_at IS NOT NULL AND NEW.resolved_at < NEW.started_at THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bitiş zamanı başlangıçtan önce olamaz.';
    END IF;
    IF NEW.status = 'closed' THEN
        IF NEW.resolved_at IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatmak için kesintinin bittiği zamanı girin.';
        END IF;
        IF COALESCE(TRIM(NEW.lessons), '') = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatmak için sonradan değerlendirmeyi (alınan dersler) yazın.';
        END IF;
        IF (SELECT COUNT(*) FROM incident_processes WHERE incident_id = NEW.id AND restored_at IS NULL) > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hizmeti geri gelmemiş süreç varken kesinti kapatılamaz.';
        END IF;
        SET NEW.closed_at = NOW();
    END IF;
END
//

CREATE TRIGGER trg_ip_bi BEFORE INSERT ON incident_processes FOR EACH ROW
BEGIN
    IF (SELECT status FROM incidents WHERE id = NEW.incident_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesinti kaydı değiştirilemez.';
    END IF;
    IF NEW.restored_at IS NOT NULL AND NEW.restored_at < NEW.down_at THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hizmetin geri geldiği zaman, durduğu zamandan önce olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_ip_bu BEFORE UPDATE ON incident_processes FOR EACH ROW
BEGIN
    IF (SELECT status FROM incidents WHERE id = OLD.incident_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesinti kaydı değiştirilemez.';
    END IF;
    IF NEW.restored_at IS NOT NULL AND NEW.restored_at < NEW.down_at THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hizmetin geri geldiği zaman, durduğu zamandan önce olamaz.';
    END IF;
END
//

CREATE TRIGGER trg_ip_bd BEFORE DELETE ON incident_processes FOR EACH ROW
BEGIN
    IF (SELECT status FROM incidents WHERE id = OLD.incident_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesinti kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_ipl_bi BEFORE INSERT ON incident_plans FOR EACH ROW
BEGIN
    IF (SELECT status FROM incidents WHERE id = NEW.incident_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesinti kaydı değiştirilemez.';
    END IF;
END
//

CREATE TRIGGER trg_ev_bi BEFORE INSERT ON incident_events FOR EACH ROW
BEGIN
    IF (SELECT status FROM incidents WHERE id = NEW.incident_id) = 'closed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapanmış kesintiye not eklenemez.';
    END IF;
END
//

CREATE TRIGGER trg_ev_bu BEFORE UPDATE ON incident_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Zaman çizelgesi kayıtları değiştirilemez.';
END
//

CREATE TRIGGER trg_ev_bd BEFORE DELETE ON incident_events FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Zaman çizelgesi kayıtları silinemez.';
END
//

-- ================================================================== Bulgular
CREATE TRIGGER trg_fd_bi BEFORE INSERT ON findings FOR EACH ROW
BEGIN
    IF NEW.status <> 'open' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bulgu açık olarak kaydedilir.';
    END IF;
    IF (NEW.source = 'exercise' AND NEW.exercise_id IS NULL) OR (NEW.source = 'incident' AND NEW.incident_id IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bulgunun geldiği tatbikat ya da kesinti belirtilmeli.';
    END IF;
END
//

CREATE TRIGGER trg_fd_bu BEFORE UPDATE ON findings FOR EACH ROW
BEGIN
    IF OLD.status = 'done' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatılmış bulgu değiştirilemez.';
    END IF;
    IF NEW.status = 'done' THEN
        IF COALESCE(TRIM(NEW.closure_note), '') = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kapatmak için ne yapıldığını yazın.';
        END IF;
        SET NEW.closed_at = NOW();
    END IF;
END
//
