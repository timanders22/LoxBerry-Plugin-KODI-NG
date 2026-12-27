<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Kodi NG',
    'bibliothek' => 'bin/ko_lib.php',
    'lage' => 'ko_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('kodi.json' => '.backup.json'),
);
