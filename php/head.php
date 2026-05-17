<?php
// php/head.php — shared <head> partial, zero external requests
$pageTitle = $pageTitle ?? 'TalentBridge';
$depth     = $depth ?? '../';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="TalentBridge — Student Job Portal">
<title><?= htmlspecialchars($pageTitle) ?> — TalentBridge</title>
<!-- 100% local assets only -->
<link rel="stylesheet" href="<?= $depth ?>css/style.min.css">
<link rel="stylesheet" href="<?= $depth ?>css/icons.min.css">
<style>
/* Critical inline — renders navbar instantly before CSS is parsed */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,-apple-system,sans-serif;background:#f9fafb;color:#1f2937}
.navbar{background:#fff;border-bottom:1px solid #e5e7eb;position:sticky;top:0;z-index:1000;height:68px;display:flex;align-items:center}
</style>
