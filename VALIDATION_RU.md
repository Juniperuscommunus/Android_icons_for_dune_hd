# Проверка версии 0.4.0

Локальный PHP 5.3: 179 проверок пройдено. Все PHP-файлы и изменённый
штатный apps_screen.php прошли проверку синтаксиса.
Проверены независимые режимы, миграция состояния, сброс ручных иконок к текущей теме,
раздельные Android/ATV, отмена выбора, повреждённые изображения и кеш,
штатный контракт ChooseFile и LoadAndScaleImage, владение копией и откат
при несовместимом изменении прошивки. Файлы firmware не записывались.

Иконка logo.png скопирована побайтно. SHA256: 196a34845f5b66f816ef1d8364764294000facbf39eed52e976497a02622d3a5.
Манифест: schema 2, версия 400, подтверждение обновления, без install/update-запуска,
без бейджа; все указанные ресурсы присутствуют.
Метаданные обновления: MD5 архива и размер распакованных файлов сверены.
Адрес автообновления подготовлен; метаданные готовы к публикации вместе с проверенными пакетами.

## Проверки на устройстве

```
ISOLATED DEVICE TESTS: /data/local/tmp/tiles040-validation-1797163956
C:\workspace\tiles040_device_input\: 27 files pushed, 0 skipped. 0.4 MB/s (428041 bytes in 0.976s)


Read-only stock library aliases prepared inside test directory: 125
test_engine.php
PASS 28 checks


test_ui.php
PASS 29 UI checks


test_android.php
PASS 26 Android checks


test_modes.php
PASS 12 independent mode checks


test_grid.php
PASS 50 grid checks


test_custom_icons.php
PASS 21 custom icon checks


test_icon_menu_overlay.php
PASS 13 native screen overlay checks


No syntax errors detected in /data/local/tmp/tiles040-validation-1797163956/plugin/android_overlay.php


No syntax errors detected in /data/local/tmp/tiles040-validation-1797163956/tests/patched_apps_screen.fixture


ALL DEVICE CHECKS PASSED (shell UID, temporary fixtures only)
```

Экранный выбор файла и отображение иконки после быстрого перезапуска пользователем
в этой сборке ещё не проверены. Установленный плагин и оболочка не перезапускались.
