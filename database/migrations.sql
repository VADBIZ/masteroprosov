-- Пример миграции: добавление поля description к опросу
ALTER TABLE polls ADD COLUMN description TEXT NULL;