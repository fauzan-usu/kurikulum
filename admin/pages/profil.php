<?php
// admin/pages/profil.php - wrapper yang include user profil
require_once __DIR__ . '/../../config/database.php';
requireAdmin();
include __DIR__ . '/../../user/pages/profil.php';
