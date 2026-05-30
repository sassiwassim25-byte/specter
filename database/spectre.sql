-- =============================================================
-- Spectre — Personalized Calisthenics Training Platform
-- Database schema + seed data
-- MySQL 8.0+ | Charset: utf8mb4
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS spectre
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE spectre;

-- -----------------------------------------------------------
-- users
-- -----------------------------------------------------------
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS skill_progressions;
DROP TABLE IF EXISTS progress;
DROP TABLE IF EXISTS workouts;
DROP TABLE IF EXISTS goals;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS exercises;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) DEFAULT NULL,
  age           TINYINT UNSIGNED DEFAULT NULL,
  gender        ENUM('male','female','other','prefer_not_to_say') DEFAULT NULL,
  height_cm     DECIMAL(5,2) DEFAULT NULL,
  weight_kg     DECIMAL(5,2) DEFAULT NULL,
  body_type     ENUM('ectomorph','mesomorph','endomorph') DEFAULT NULL,
  level         ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_body_type (body_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- goals
-- -----------------------------------------------------------
CREATE TABLE goals (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  goal_type  ENUM('skill','fitness') NOT NULL,
  goal_name  VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_goals_user_id (user_id),
  KEY idx_goals_type (goal_type),
  CONSTRAINT fk_goals_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- workouts
-- -----------------------------------------------------------
CREATE TABLE workouts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  workout_type     VARCHAR(50)  NOT NULL,
  body_type_target ENUM('ectomorph','mesomorph','endomorph') NOT NULL,
  difficulty       ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  exercises_json   TEXT NOT NULL,
  workout_date     DATE NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_workouts_user_id (user_id),
  KEY idx_workouts_date (workout_date),
  CONSTRAINT fk_workouts_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- progress
-- -----------------------------------------------------------
CREATE TABLE progress (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  metric_type    ENUM('strength','skill','body') NOT NULL,
  metric_name    VARCHAR(100) NOT NULL,
  value          FLOAT NOT NULL,
  unit           VARCHAR(20) NOT NULL DEFAULT '',
  recorded_date  DATE NOT NULL,
  notes          TEXT DEFAULT NULL,
  KEY idx_progress_user_id (user_id),
  KEY idx_progress_metric (metric_type, metric_name),
  KEY idx_progress_date (recorded_date),
  CONSTRAINT fk_progress_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- skill_progressions
-- -----------------------------------------------------------
CREATE TABLE skill_progressions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  skill_name    VARCHAR(50) NOT NULL,
  current_stage INT UNSIGNED NOT NULL DEFAULT 0,
  stages_json   TEXT NOT NULL,
  last_updated  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_skill_user (user_id, skill_name),
  CONSTRAINT fk_skill_progressions_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- exercises (library)
-- -----------------------------------------------------------
CREATE TABLE exercises (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  category       ENUM('push','pull','legs','core','skill') NOT NULL,
  difficulty     ENUM('beginner','intermediate','advanced') NOT NULL,
  target_muscles TEXT NOT NULL,
  description    TEXT NOT NULL,
  instructions   TEXT NOT NULL,
  image_path     VARCHAR(255) DEFAULT NULL,
  KEY idx_exercises_category (category),
  KEY idx_exercises_difficulty (difficulty)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- products (Spectre apparel)
-- -----------------------------------------------------------
CREATE TABLE products (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(150) NOT NULL,
  description      TEXT NOT NULL,
  price            DECIMAL(10,2) NOT NULL,
  category         ENUM('tshirt','compression','shorts','sweatpants') NOT NULL,
  image_path       VARCHAR(255) DEFAULT NULL,
  sizes_available  JSON NOT NULL,
  stock            INT UNSIGNED NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_products_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- cart
-- -----------------------------------------------------------
CREATE TABLE cart (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  size       VARCHAR(10) NOT NULL,
  quantity   INT UNSIGNED NOT NULL DEFAULT 1,
  added_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cart_user_id (user_id),
  UNIQUE KEY uq_cart_user_product_size (user_id, product_id, size),
  CONSTRAINT fk_cart_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cart_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- orders
-- -----------------------------------------------------------
CREATE TABLE orders (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id           INT UNSIGNED NOT NULL,
  total_price       DECIMAL(10,2) NOT NULL,
  status            ENUM('pending','confirmed','shipped','delivered') NOT NULL DEFAULT 'pending',
  items_json        TEXT NOT NULL,
  order_date        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  shipping_address  TEXT NOT NULL,
  KEY idx_orders_user_id (user_id),
  KEY idx_orders_status (status),
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
-- SEED: 30 calisthenics exercises
-- =============================================================
INSERT INTO exercises (name, category, difficulty, target_muscles, description, instructions, image_path) VALUES
('Push-Up', 'push', 'beginner', 'Chest, Triceps, Shoulders', 'Fundamental horizontal pushing movement for upper body strength.', 'Hands shoulder-width, body straight, lower chest to floor, press up. Keep core tight.', 'assets/images/exercises/push-up.jpg'),
('Knee Push-Up', 'push', 'beginner', 'Chest, Triceps', 'Scaled push-up for building pressing strength.', 'Same as push-up but knees on ground. Maintain straight line from knees to head.', 'assets/images/exercises/knee-push-up.jpg'),
('Diamond Push-Up', 'push', 'intermediate', 'Triceps, Chest', 'Close-grip push-up emphasizing triceps.', 'Hands form diamond under chest. Lower with elbows tucked. Press to full lockout.', 'assets/images/exercises/diamond-push-up.jpg'),
('Pike Push-Up', 'push', 'intermediate', 'Shoulders, Triceps', 'Vertical pressing pattern preparing for handstand push-ups.', 'Hips high in pike. Lower head between hands. Press back to pike position.', 'assets/images/exercises/pike-push-up.jpg'),
('Decline Push-Up', 'push', 'intermediate', 'Upper Chest, Shoulders', 'Feet-elevated push-up for increased shoulder load.', 'Feet on bench or box. Perform controlled push-ups with full range of motion.', 'assets/images/exercises/decline-push-up.jpg'),
('Archer Push-Up', 'push', 'advanced', 'Chest, Triceps, Core', 'Unilateral push-up building toward one-arm strength.', 'Shift weight to one arm while other arm extends sideways. Alternate sides each rep.', 'assets/images/exercises/archer-push-up.jpg'),
('Dips (Parallel Bars)', 'push', 'intermediate', 'Chest, Triceps, Shoulders', 'Vertical push using parallel bars or sturdy surfaces.', 'Lean slightly forward, lower until upper arms parallel, press to lockout. Control descent.', 'assets/images/exercises/dips.jpg'),
('Pull-Up', 'pull', 'intermediate', 'Lats, Biceps, Upper Back', 'Essential vertical pull for back and arm strength.', 'Hang with overhand grip, pull chin over bar, lower with control. Avoid kipping initially.', 'assets/images/exercises/pull-up.jpg'),
('Chin-Up', 'pull', 'intermediate', 'Biceps, Lats', 'Underhand grip pull emphasizing biceps.', 'Supinated grip, pull chest toward bar, lower slowly to dead hang.', 'assets/images/exercises/chin-up.jpg'),
('Australian Pull-Up', 'pull', 'beginner', 'Lats, Rhomboids, Biceps', 'Horizontal row using a low bar or rings.', 'Body straight under bar, pull chest to bar, lower with control.', 'assets/images/exercises/australian-pull-up.jpg'),
('Negative Pull-Up', 'pull', 'beginner', 'Lats, Biceps', 'Eccentric-only pull-up for building pull strength.', 'Jump or step to top position, lower over 3–5 seconds. Reset and repeat.', 'assets/images/exercises/negative-pull-up.jpg'),
('Scapular Pull-Up', 'pull', 'beginner', 'Lower Traps, Lats', 'Isolation drill for scapular depression and control.', 'Hang from bar, depress and retract scapula without bending elbows. Return to passive hang.', 'assets/images/exercises/scapular-pull-up.jpg'),
('Wide Grip Pull-Up', 'pull', 'advanced', 'Lats, Teres Major', 'Wider grip emphasizing lat width.', 'Grip wider than shoulders, pull with elbows driving down and back.', 'assets/images/exercises/wide-pull-up.jpg'),
('Bodyweight Row', 'pull', 'beginner', 'Mid Back, Biceps', 'Ring or bar row at waist height.', 'Feet planted, pull rings to ribs, squeeze shoulder blades at top.', 'assets/images/exercises/bodyweight-row.jpg'),
('Bodyweight Squat', 'legs', 'beginner', 'Quads, Glutes', 'Fundamental lower body movement pattern.', 'Feet shoulder-width, sit back and down, thighs parallel, drive through heels to stand.', 'assets/images/exercises/squat.jpg'),
('Jump Squat', 'legs', 'intermediate', 'Quads, Glutes, Calves', 'Explosive squat for power and conditioning.', 'Squat down, explode upward into jump, land softly and repeat.', 'assets/images/exercises/jump-squat.jpg'),
('Bulgarian Split Squat', 'legs', 'intermediate', 'Quads, Glutes', 'Single-leg squat with rear foot elevated.', 'Rear foot on bench, lower front knee to ~90°, drive up through front heel.', 'assets/images/exercises/bulgarian-split-squat.jpg'),
('Pistol Squat (Assisted)', 'legs', 'advanced', 'Quads, Glutes, Balance', 'Single-leg squat progression with support.', 'Hold support, extend one leg, squat on standing leg to comfortable depth, stand up.', 'assets/images/exercises/pistol-squat.jpg'),
('Lunge', 'legs', 'beginner', 'Quads, Glutes, Hamstrings', 'Alternating forward lunge for unilateral leg strength.', 'Step forward, lower back knee toward floor, push back to start. Alternate legs.', 'assets/images/exercises/lunge.jpg'),
('Calf Raise', 'legs', 'beginner', 'Calves', 'Straight-leg calf raise for lower leg development.', 'Rise onto toes at edge of step, pause, lower heels below parallel for stretch.', 'assets/images/exercises/calf-raise.jpg'),
('Plank', 'core', 'beginner', 'Abs, Obliques, Lower Back', 'Isometric core stability hold.', 'Forearms and toes on floor, body straight, brace abs for 30–60 seconds.', 'assets/images/exercises/plank.jpg'),
('Hollow Body Hold', 'core', 'intermediate', 'Abs, Hip Flexors', 'Gymnastics-style core tension for skills.', 'Lower back pressed to floor, arms and legs extended off ground, hold position.', 'assets/images/exercises/hollow-body.jpg'),
('Leg Raise', 'core', 'intermediate', 'Lower Abs, Hip Flexors', 'Hanging or lying leg raise for lower ab strength.', 'Hang from bar or lie flat, raise legs to horizontal without swinging.', 'assets/images/exercises/leg-raise.jpg'),
('Russian Twist', 'core', 'beginner', 'Obliques', 'Rotational core exercise.', 'Seated, lean back slightly, rotate torso side to side with control.', 'assets/images/exercises/russian-twist.jpg'),
('L-Sit (Floor)', 'core', 'advanced', 'Abs, Hip Flexors, Triceps', 'Compression hold building toward L-sit on bars.', 'Hands beside hips on floor, press down, lift feet off ground, hold.', 'assets/images/exercises/l-sit.jpg'),
('Dead Bug', 'core', 'beginner', 'Deep Core, Coordination', 'Anti-extension drill for spinal stability.', 'On back, opposite arm and leg extend while low back stays flat on floor.', 'assets/images/exercises/dead-bug.jpg'),
('Wall Handstand', 'skill', 'beginner', 'Shoulders, Core, Wrists', 'First handstand progression against a wall.', 'Kick up to wall, stack shoulders over wrists, engage core, hold 20–45 seconds.', 'assets/images/exercises/wall-handstand.jpg'),
('Frog Stand', 'skill', 'beginner', 'Shoulders, Wrists, Core', 'Intro planche balance on bent arms.', 'Hands on floor, knees on elbows, lean forward until feet lift slightly. Hold balance.', 'assets/images/exercises/frog-stand.jpg'),
('Tuck Front Lever', 'skill', 'intermediate', 'Lats, Core, Shoulders', 'Tucked front lever hold on bar or rings.', 'Hang, tuck knees to chest, depress scapula, bring back parallel to floor, hold.', 'assets/images/exercises/tuck-front-lever.jpg'),
('Muscle-Up Negative', 'skill', 'advanced', 'Lats, Chest, Triceps', 'Eccentric muscle-up for transition strength.', 'Start at top of bar support, lower slowly through transition to hang over 5+ seconds.', 'assets/images/exercises/muscle-up-negative.jpg');

-- =============================================================
-- SEED: 8 Spectre apparel products
-- =============================================================
INSERT INTO products (name, description, price, category, image_path, sizes_available, stock) VALUES
('Spectre Logo Tee — Black', 'Premium cotton tee with electric lime Spectre logo. Breathable fit for training and streetwear.', 29.99, 'tshirt', 'assets/images/products/logo-tee-black.jpg', '["S","M","L","XL","XXL"]', 120),
('Spectre Logo Tee — Charcoal', 'Soft-wash charcoal tee with reflective lime branding. Lightweight everyday wear.', 29.99, 'tshirt', 'assets/images/products/logo-tee-charcoal.jpg', '["S","M","L","XL","XXL"]', 95),
('Spectre Compression Top', 'Moisture-wicking compression top for skill sessions and high-volume workouts.', 39.99, 'compression', 'assets/images/products/compression-top.jpg', '["S","M","L","XL"]', 80),
('Spectre Training Shorts', '4-way stretch shorts with deep pockets and reinforced gusset for deep squats and flags.', 34.99, 'shorts', 'assets/images/products/training-shorts.jpg', '["S","M","L","XL"]', 110),
('Spectre Skill Shorts — Lime Trim', 'Lightweight shorts with lime accent piping and inner brief liner.', 36.99, 'shorts', 'assets/images/products/skill-shorts.jpg', '["S","M","L","XL"]', 75),
('Spectre Tapered Sweatpants', 'Tapered-fit sweatpants in black with minimal lime stripe. Ideal for warm-ups and recovery.', 49.99, 'sweatpants', 'assets/images/products/sweatpants.jpg', '["S","M","L","XL","XXL"]', 60),
('Spectre Heavyweight Hoodie', 'Oversized hoodie with embossed Spectre mark. Fleece-lined for off-day comfort.', 59.99, 'sweatpants', 'assets/images/products/hoodie.jpg', '["M","L","XL","XXL"]', 45),
('Spectre Flag Tank', 'Racerback tank celebrating the human flag skill line. Show your progression.', 24.99, 'tshirt', 'assets/images/products/flag-tank.jpg', '["S","M","L","XL"]', 90);
