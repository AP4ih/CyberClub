CYBERCLUB — ИСПРАВЛЕНИЕ РАСЧЁТНОЙ ВЫРУЧКИ

Заменяется только:
CyberClub/app/Http/Controllers/AdminController.php

Теперь в статистику «Расчётная выручка» входят только бронирования со статусами:
- confirmed — подтверждено;
- completed — завершено.

Бронирования со статусом in_progress не включаются.

Установка:
1. Распакуйте папку CyberClub из архива в C:\OpenServer\domains\CyberClub.
2. Подтвердите замену файла.
3. Выполните в Git Bash:
   php artisan optimize:clear

Миграции не нужны. База данных не изменяется.
