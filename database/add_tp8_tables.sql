-- Migration TP8 : Commentaires (avec notes et likes) et Questions/Réponses imbriquées

CREATE TABLE IF NOT EXISTS `commentaires` (
  `id_commentaire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_art` INT NOT NULL,
  `id_user` INT UNSIGNED NOT NULL,
  `note` TINYINT UNSIGNED NOT NULL,
  `titre` VARCHAR(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commentaire` TEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_soumission` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_commentaire`),
  KEY `idx_commentaires_art` (`id_art`),
  KEY `idx_commentaires_user` (`id_user`),
  CONSTRAINT `chk_commentaires_note` CHECK (`note` BETWEEN 1 AND 5),
  CONSTRAINT `fk_commentaires_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  CONSTRAINT `fk_commentaires_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commentaire_likes` (
  `id_like` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_commentaire` INT UNSIGNED NOT NULL,
  `id_user` INT UNSIGNED NOT NULL,
  `date_like` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_like`),
  UNIQUE KEY `uniq_commentaire_like_user` (`id_commentaire`, `id_user`),
  KEY `idx_likes_user` (`id_user`),
  CONSTRAINT `fk_likes_commentaire` FOREIGN KEY (`id_commentaire`) REFERENCES `commentaires` (`id_commentaire`) ON DELETE CASCADE,
  CONSTRAINT `fk_likes_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `id_question` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_art` INT NOT NULL,
  `id_user` INT UNSIGNED NOT NULL,
  `id_parent` INT UNSIGNED DEFAULT NULL,
  `contenu` TEXT COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_soumission` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_question`),
  KEY `idx_questions_art` (`id_art`),
  KEY `idx_questions_user` (`id_user`),
  KEY `idx_questions_parent` (`id_parent`),
  CONSTRAINT `fk_questions_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  CONSTRAINT `fk_questions_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_questions_parent` FOREIGN KEY (`id_parent`) REFERENCES `questions` (`id_question`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
