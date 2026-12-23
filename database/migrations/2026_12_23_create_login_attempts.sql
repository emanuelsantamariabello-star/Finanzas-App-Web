-- Finanzas App Web - Límite de intentos fallidos de inicio de sesión

CREATE TABLE IF NOT EXISTS login_attempts (
  identifier_hash CHAR(64) NOT NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  window_started DATETIME NOT NULL,
  blocked_until DATETIME NULL,
  PRIMARY KEY (identifier_hash),
  KEY idx_login_attempts_window (window_started)
) ENGINE=InnoDB;
