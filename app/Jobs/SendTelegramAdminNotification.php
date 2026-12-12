<?php

require_once dirname(__DIR__, 3).'/fakturky/app/Services/RegistrationSpamFilter.php';
require_once dirname(__DIR__, 3).'/fakturky/app/Services/TelegramAdminOutbox.php';
require_once dirname(__DIR__, 3).'/fakturky/app/Jobs/SendTelegramAdminNotification.php';
