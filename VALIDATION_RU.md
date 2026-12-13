# Проверка версии 1.0.0

Локальный PHP 5.3: 244 проверок пройдено. Все PHP-файлы и изменённый
штатный apps_screen.php прошли проверку синтаксиса.
Проверены независимые режимы, миграция состояния, сброс ручных иконок к текущей теме,
раздельные Android/ATV, установщики и ярлыки без APK, автоматическое сопоставление имён PNG, отмена выбора, повреждённые изображения и кеш,
штатный контракт ChooseFile и LoadAndScaleImage, владение копией и откат
при несовместимом изменении прошивки. Межплиточный интервал проверен на 0/2/4/6/8/10, без накопления отступов, с сохранением новых сервисов, порядка и чужих изменений. Используется штатный .json.update и флаг shell_ext. Файлы firmware не записывались.

Иконка logo.png скопирована побайтно. SHA256: 196a34845f5b66f816ef1d8364764294000facbf39eed52e976497a02622d3a5.
Манифест: schema 2, версия 400, подтверждение обновления, без install/update-запуска,
без бейджа; все указанные ресурсы присутствуют.
Метаданные обновления: MD5 архива и размер распакованных файлов сверены.
Адрес автообновления: Juniperuscommunus/Android_icons_for_dune_hd. Метаданные публикуются после проверки готовых пакетов.

## Проверки на устройстве

```
ISOLATED DEVICE TESTS: /data/local/tmp/tiles100-validation-1797168777
C:\workspace\tiles100_device_input\: 30 files pushed, 0 skipped. 0.5 MB/s (448943 bytes in 0.865s)


Read-only stock library aliases prepared inside test directory: 125
test_engine.php
PASS 28 checks


test_ui.php
PASS 36 UI checks


test_android.php
PASS 26 Android checks


test_modes.php
PASS 12 independent mode checks


test_grid.php
PASS 50 grid checks


test_custom_icons.php
PASS 21 custom icon checks


test_icon_menu_overlay.php
PASS 14 native screen overlay checks


test_shortcuts.php
PASS 28 predefined shortcut checks


test_spacing.php
PASS 29 service spacing checks


No syntax errors detected in /data/local/tmp/tiles100-validation-1797168777/plugin/android_overlay.php


No syntax errors detected in /data/local/tmp/tiles100-validation-1797168777/tests/patched_apps_screen.fixture


ALL DEVICE CHECKS PASSED (shell UID, temporary fixtures only)
```

Экранный выбор файла и отображение иконки после быстрого перезапуска пользователем
в этой сборке ещё не проверены. Установленный плагин и оболочка не перезапускались.
